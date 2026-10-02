<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SitemapService;

class GenerateSitemaps extends Command
{
    protected $signature = 'sitemap:generate {--ping : Ping search engines after generating}';
    protected $description = 'Generate all sitemaps and the sitemap index.';

    public function handle(SitemapService $service): int
    {
        $this->info('Generating sitemaps...');
        $service->generate(ping: (bool)$this->option('ping'));
        $this->info('Done. Files written to public/sitemaps/');
        $this->info('Index: ' . url('/sitemaps/sitemap.xml'));
        return self::SUCCESS;
    }
}
