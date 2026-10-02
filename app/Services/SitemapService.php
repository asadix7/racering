<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Competition\Competition;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapIndex;
use Spatie\Sitemap\Tags\Url as SiteUrl;

// مدل‌ها (تنظیم به فضای نام واقعی پروژه)
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;

class SitemapService
{
    const DIR = './../public_html/sitemaps';
    const MAX_URLS_PER_FILE = 50000;   // محدودیت پروتکل
    const MAX_FILE_BYTES     = 50000000; // ~50MB

    public function generate(bool $ping = false): void
    {
        // 1) آماده‌سازی پوشه
        if (!File::exists(base_path(self::DIR))) {
            File::makeDirectory(base_path(self::DIR), 0775, true);
        }

        // 2) تولید فایل‌های بخش‌ها
        $sections = [];

        // صفحات اصلی
        $sections[] = $this->generateMainPages('main-pages');

        // بلاگ: پست‌ها / دسته‌ها / تگ‌ها
        $sections = array_merge($sections, $this->generateBlogPosts('blog-posts'));
        $sections[] = $this->generateSimpleList('blog-categories', $this->categoryQuery(), fn($c) => route('blog.category', $c->slug));
        $sections[] = $this->generateSimpleList('blog-tags', $this->tagQuery(), fn($t) => route('tag', $t->slug));

        // تورنمنت‌ها
        $sections = array_merge($sections, $this->generateTournaments('tournaments'));

        // کاربران عمومی
        $sections[] = $this->generateSimpleList('users', $this->userQuery(), fn($u) => route('users.profile', $u->username ?? $u->id), changefreq: 'weekly', priority: 0.4);

        // 3) ساخت Sitemap Index
        $index = SitemapIndex::create();
        foreach (array_filter($sections) as $file) {
            $index->add(URL::to('/sitemaps/'.$file));
        }
        $index->writeToFile(base_path(self::DIR.'/sitemap.xml'));
        $indexPath = base_path(self::DIR.'/sitemap.xml');
        $index->writeToFile($indexPath);
        // add XSL to the index itself
        $this->injectXsl($indexPath, '/sitemap.xsl');
        // 4) پینگ موتورهای جستجو (اختیاری)
        if ($ping) {
            $this->pingSearchEngines(URL::to('/sitemaps/sitemap.xml'));
        }
    }

    /* =================== Query Builders (فقط صفحات عمومی) =================== */

    protected function postQuery()
    {
        // فیلتر پست‌های منتشرشده و عمومی (فیلدها را با پروژه خود هماهنگ کنید)
        return BlogPost::query()
            ->where('publish', true)
            ->orderBy('id');
    }

    protected function categoryQuery()
    {
        return Category::query()
            ->orderBy('id');
    }

    protected function tagQuery()
    {
        return Tag::query()
            ->orderBy('id');
    }

    protected function tournamentQuery()
    {
        // فعال و گذشته (اما عمومی و قابل ایندکس)
        return Competition::query()
            ->where('publish', true)
            ->orderBy('id');
    }

    protected function userQuery()
    {
        return User::query()
            ->orderBy('id');
    }

    /* =================== Generators =================== */

    protected function generateMainPages(string $base): string
    {
        $sitemap = Sitemap::create();

        // صفحات اصلی پروژه—در صورت تغییر، مسیرها را تنظیم کنید
        $pages = [
            ['loc' => url('/'),                 'changefreq' => 'daily',   'priority' => 1.0],
            ['loc' => url('/about'),            'changefreq' => 'monthly', 'priority' => 0.5],
            ['loc' => url('/contact'),          'changefreq' => 'monthly', 'priority' => 0.5],
            ['loc' => url('/blog'),             'changefreq' => 'daily',   'priority' => 0.8],
            ['loc' => url('/tournaments'),      'changefreq' => 'daily',   'priority' => 0.7],
            ['loc' => url('/social'),           'changefreq' => 'daily',   'priority' => 0.6],
            // صفحات مهم دیگر…
        ];

        foreach ($pages as $p) {
            $tag = SiteUrl::create($p['loc'])
                ->setChangeFrequency($p['changefreq'])
                ->setPriority($p['priority'])
                ->setLastModificationDate(Carbon::now());

            $sitemap->add($tag);
        }

        $filename = $base.'.xml';
        $sitemap->writeToFile(base_path(self::DIR.'/'.$filename));
        return $filename;
    }

    /**
     * تولید سایت‌مپ بزرگ با تقسیم خودکار به چند فایل (۵۰k/۵۰MB)
     */
    protected function generateBigList(
        string $base,
        $query,
        callable $urlResolver,
        callable $lastmodResolver = null,
        string $changefreq = 'daily',
        float $priority = 0.6,
        callable $imageResolver = null,
        callable $videoResolver = null
    ): array {
        $files = [];

        $count = 0;
        $fileIndex = 1;
        $sitemap = Sitemap::create();

        $flush = function () use (&$sitemap, &$files, $base, &$fileIndex) {
            if (count($sitemap->getTags()) === 0) return;
            $filename = $fileIndex === 1 ? "{$base}.xml" : "{$base}-{$fileIndex}.xml";
            $sitemap->writeToFile(base_path(SitemapService::DIR . "/{$filename}"));
            $files[] = $filename;
            $fileIndex++;
            $this->injectXsl(base_path(self::DIR.'/'.$filename), '/sitemap.xsl');
            $sitemap = Sitemap::create();


        };

        $query->chunkById(2000, function ($items) use (&$count, &$sitemap, $flush, $urlResolver, $lastmodResolver, $changefreq, $priority, $imageResolver, $videoResolver) {
            foreach ($items as $item) {
                $loc = $urlResolver($item);
                if (!$loc) continue;

                $tag = SiteUrl::create($loc)
                    ->setChangeFrequency($changefreq)
                    ->setPriority($priority);

                if ($lastmodResolver) {
                    $lm = $lastmodResolver($item);
                    if ($lm) $tag->setLastModificationDate(Carbon::parse($lm));
                }

                // تصویر شاخص (اختیاری، فقط عمومی)
                if ($imageResolver) {
                    $imageUrl = $imageResolver($item);
                    if ($imageUrl) {
                        // Spatie\Sitemap پشتیبانی از image دارد
                        $tag->addImage($imageUrl);
                    }
                }

                // ویدیو (اختیاری) — توجه: نسخه فعلی Spatie ممکن است VideoTag نداشته باشد.
                // اگر نیاز قطعی به ویدئو دارید و نسخه شما پشتیبانی نمی‌کند،
                // یا به ساخت دستی XML برای <video:video> بروید، یا از پکیج Laravelium استفاده کنید.
                if ($videoResolver) {
                    $videoUrl = $videoResolver($item);
                    if ($videoUrl && method_exists($tag, 'addVideo')) {
                        $tag->addVideo($videoUrl); // در صورت عدم پشتیبانی، این خط را حذف/شرطی کنید
                    }
                }

                $sitemap->add($tag);
                $count++;

                // محدودیت‌ها: 50k URL یا حدود 48MB (حاشیه امن)
                if ($count % self::MAX_URLS_PER_FILE === 0) {
                    $flush();
                } elseif ($this->approxBytes($sitemap) > 48_000_000) {
                    $flush();
                }
            }
        });

        // باقیمانده
        $flush();

        return $files;
    }

    protected function approxBytes(Sitemap $sitemap): int
    {
        // تقریب حجم با serialize ساده (کافی برای رول کردن فایل)
        return strlen($sitemap->render());
    }

    /* ----- بلاگ: پست‌ها ----- */
    protected function generateBlogPosts(string $base): array
    {
        return $this->generateBigList(
            base: $base,
            query: $this->postQuery(),
            urlResolver: fn($p) => route('blog.single', $p->slug),
            lastmodResolver: fn( $p) => $p->updated_at ?? $p->created_at,
            changefreq: 'daily',
            priority: 0.8,
            imageResolver: function ( $p) {
        // مسیر تصویر شاخص—با پروژه هماهنگ کنید
        return $p->cover_url ?? $p->thumbnail_url ?? null;
    },
            videoResolver: function ( $p) {
        // URL ویدیو شاخص—در صورت عدم پشتیبانی، null برگردانید
        return $p->video_url ?? null;
    }
        );
    }

    /* ----- لیست‌های ساده: کتگوری/تگ/یوزر ----- */
    protected function generateSimpleList(string $base, $query, callable $urlResolver, string $changefreq = 'weekly', float $priority = 0.5): string
    {
        $sitemap = Sitemap::create();

        $query->chunkById(5000, function ($items) use ($sitemap, $urlResolver, $changefreq, $priority) {
            foreach ($items as $item) {
                $loc = $urlResolver($item);
                if (!$loc) continue;

                $tag = SiteUrl::create($loc)
                    ->setChangeFrequency($changefreq)
                    ->setPriority($priority)
                    ->setLastModificationDate(Carbon::parse($item->updated_at ?? $item->created_at ?? now()));

                $sitemap->add($tag);
            }
        });

        $filename = $base.'.xml';
        $sitemap->writeToFile(base_path(self::DIR.'/'.$filename));
        return $filename;
    }

    /* ----- تورنمنت‌ها ----- */
    protected function generateTournaments(string $base): array
    {
        return $this->generateBigList(
            base: $base,
            query: $this->tournamentQuery(),
            urlResolver: fn( $t) => route('competitions.show', $t->slug ?? $t->id),
            lastmodResolver: function ( $t) {
        // به‌روز‌رسانی منطقی: آخرین زمان آپدیت یا تاریخ پایان
        return $t->updated_at ?? $t->end_at ?? $t->start_at ?? $t->created_at;
    },
            changefreq: 'daily',
            priority: 0.7,
            imageResolver: fn( $t) => $t->cover_url ?? $t->banner_url ?? null,
            videoResolver: fn( $t) => $t->promo_video_url ?? null
        );
    }

    /* ----- سوشال پست‌ها (اختیاری) ----- */
    protected function generateSocialPosts(string $base): array
    {
        return $this->generateBigList(
            base: $base,
            query: $this->socialQuery(),
            urlResolver: fn(SocialContent $s) => route('social.post', $s->id),
            lastmodResolver: fn(SocialContent $s) => $s->updated_at ?? $s->created_at,
            changefreq: 'hourly',
            priority: 0.5,
            imageResolver: fn(SocialContent $s) => $s->image_url ?? null,
            videoResolver: fn(SocialContent $s) => $s->video_url ?? null
        );
    }

    /* ----- پینگ موتورهای جستجو ----- */
    protected function pingSearchEngines(string $indexUrl): void
    {
        // می‌توانید به‌جای HTTP Client داخلی، curl ساده هم استفاده کنید
        try {
            @file_get_contents("https://www.google.com/ping?sitemap=" . urlencode($indexUrl));
            @file_get_contents("https://www.bing.com/ping?sitemap="   . urlencode($indexUrl));
        } catch (\Throwable $e) {
            // اختیاری: لاگ
        }
    }
    protected function injectXsl(string $file, string $href): void
    {
        if (!file_exists($file)) return;

        $xml = file_get_contents($file);
        if (strpos($xml, '<?xml-stylesheet') === false) {
            $xml = preg_replace(
                '/^\<\?xml[^>]+\?\>/',
                '$0'."\n".'<?xml-stylesheet type="text/xsl" href="'.$href.'"?>',
                $xml,
                1
            );
            file_put_contents($file, $xml);
        }
    }
}
