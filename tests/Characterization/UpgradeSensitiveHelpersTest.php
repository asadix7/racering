<?php

namespace Tests\Characterization;

use App\Models\Competition\Competition;
use App\Models\Options;
use App\Models\Order;
use App\Traits\CleanHtml;
use App\Traits\DateConverter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Tests\Characterization\Concerns\MoneyFixtures;
use Tests\Support\Snapshot;
use Tests\TestCase;

/**
 * Table-driven output of code that depends on third-party behavior (Carbon, morilog/verta,
 * HTMLPurifier, Intervention). A package or PHP upgrade that changes a result shows up here.
 */
#[Group('characterization')]
class UpgradeSensitiveHelpersTest extends TestCase
{
    use DatabaseTransactions;
    use MoneyFixtures;
    use Snapshot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMoney();
    }

    #[Group('INF-01')]
    public function test_jalali_formatting_and_parsing()
    {
        $rows = [];
        foreach (['2030-01-01 00:00:00', '2030-03-20 23:59:59', '2030-03-21 00:00:00', '2025-03-20 12:30:00', '2030-12-31 18:05:09'] as $date) {
            $rows[$date] = [
                'Pdate'      => Pdate($date),
                'PdateFormat' => PdateFormat($date),
                'JustPDate'  => JustPDate($date),
                'JustPTime'  => JustPTime($date),
                'month name' => verta($date)->format('%B'),
                'long'       => verta($date)->format('l j F Y'),
            ];
        }

        $parser = new class {
            use DateConverter;

            public function parse(string $date): string
            {
                return $this->convertToGregorianDate($date)->toDateTimeString();
            }
        };
        foreach (['1408-10-12', '1408/1/1', '۱۴۰۸/۱۲/۲۹', '12:30 1405/8/5', '١٤٠٨/٧/١'] as $jalali) {
            $rows["parse {$jalali}"] = $parser->parse($jalali);
        }
        $rows['Gdate [1408,1,1]'] = Gdate([1408, 1, 1])->toDateTimeString();

        $this->assertMatchesSnapshot('helpers/jalali', $rows, ['INF-01']);
    }

    #[Group('PAY-03')]
    public function test_money_helpers()
    {
        $rows = [];
        foreach (['idpay', 'asanpardakht', 'behpardakht', 'sepehr', 'zarinpal', 'zibal', 'wallet'] as $gateway) {
            foreach ([0, 1000, 105000, 1500.75] as $price) {
                $rows['priceCurrencyCorrection'][$gateway][(string) $price] = var_export(priceCurrencyCorrection($price, $gateway), true);
            }
        }
        foreach (['1,000', '1.000', '۱۰۰۰', '-500', '12abc', '', '1 000 تومان'] as $input) {
            $rows['price_filter'][$input] = var_export(price_filter($input), true);
        }
        foreach ([0, 1, 3, 20, 21] as $n) {
            $rows['number2string'][(string) $n] = number2string($n);
        }
        $rows['convert2english'] = convert2english('۱۲۳٤٥');
        $rows['convert2persian'] = convert2persian('1403 تومان ی');
        foreach ([0, 100000, 101000, 105000] as $paid) {
            $rows['site earn included in'][(string) $paid] = round(app(\App\Services\Order\OrderService::class)->get_site_earn_from_transaction($paid), 4);
        }

        $this->assertMatchesSnapshot('helpers/money', $rows, ['PAY-01', 'PAY-03']);
    }

    #[Group('TRN-05')]
    #[Group('PAY-05')]
    public function test_time_windows_computed_with_carbon()
    {
        $offsets = [
            '-72h' => -72 * 60, '-49h' => -49 * 60, '-48h' => -48 * 60, '-1h' => -60, '0' => 0, '+1h' => 60,
            '+47h59m' => 48 * 60 - 1, '+48h' => 48 * 60, '+48h59m' => 49 * 60 - 1, '+49h' => 49 * 60, '+30d' => 30 * 24 * 60,
        ];
        $rows = [];
        foreach ($offsets as $name => $minutes) {
            $competition = (new Competition())->forceFill([
                'start_at' => now()->addMinutes($minutes), 'registration_deadline' => now()->addMinutes($minutes),
            ]);
            $rows['start_at ' . $name] = [
                // KB-02: current behavior is wrong: true for starts more than 48h in the past
                'refund allowed'              => $competition->isParticipantAllowRefund(),
                'started'                     => $competition->isStarted(),
                'registration deadline passed' => $competition->registrationDeadlinePassed(),
            ];
        }

        $user = $this->user('buyer');
        $this->actingAs($user);
        foreach ([0, 119, 120, 179, 180, 600] as $age) {
            $order = Order::create([
                'user_id' => $user->id, 'payment_id' => "age{$age}", 'status' => 1, 'payed' => 1000,
                'real_amount' => 1000, 'driver' => 'idpay', 'created_at' => now()->subMinutes($age),
            ]);
            $rows["pending order {$age} minutes old"] = (int) $order->fresh()->status;
        }

        $this->assertMatchesSnapshot('helpers/time-windows', $rows, ['TRN-05', 'PAY-05']);
    }

    #[Group('TRN-01')]
    public function test_who_may_create_tournaments()
    {
        $rows = [];
        $unverified = $this->user('unverified', 0, ['phone_verified_at' => null]);
        $verified = $this->verify($this->user('verified'));
        foreach (['0', '1', '2', ''] as $option) {
            Options::query()->where('key', 'active_authentication')->update(['value' => $option]);
            foreach (['unverified' => $unverified, 'verified' => $verified] as $name => $user) {
                $this->actingAs($user);
                // KB-18: current behavior is wrong: any truthy option allows everyone
                $rows["active_authentication={$option} / {$name}"] = (bool) allow_to_create_tournaments();
            }
        }

        $this->assertMatchesSnapshot('helpers/allow-create-tournaments', $rows, ['TRN-01']);
    }

    #[Group('COM-02')]
    public function test_html_purifier_on_hostile_input()
    {
        $cleaner = new class {
            use CleanHtml;
        };
        $inputs = [
            'script'            => '<p>a</p><script>alert(1)</script>',
            'event handler'     => '<p onclick="alert(1)">a</p>',
            'image onerror'     => '<img src=x onerror=alert(1)>',
            'javascript url'    => '<a href="javascript:alert(1)">a</a>',
            'encoded js url'    => '<a href="jav&#x09;ascript:alert(1)">a</a>',
            'data url'          => '<a href="data:text/html;base64,PHNjcmlwdD4=">a</a>',
            'iframe'            => '<iframe src="https://example.test"></iframe>',
            'style tag'         => '<style>body{display:none}</style><b>b</b>',
            'style attribute'   => '<p style="position:fixed">a</p>',
            'blank target'      => '<a href="https://example.test" target="_blank">a</a>',
            'other target'      => '<a href="https://example.test" target="_top" rel="opener">a</a>',
            'unclosed'          => '<ul><li>a<li>b',
            'svg'               => '<svg onload=alert(1)><circle/></svg>',
            'persian'           => '<p dir="rtl">سلام <em>دنیا</em></p>',
            'entities'          => '5 < 6 & "7"',
        ];

        // @: HTMLPurifier tries to cache inside vendor/, which is mounted read-only here
        $this->assertMatchesSnapshot('helpers/clean-html', array_map(fn ($html) => @$cleaner->cleanHtmlText($html), $inputs), ['COM-02']);
    }

    #[Group('INF-04')]
    public function test_shape_of_uploaded_media_and_cropped_images()
    {
        Storage::fake('public');
        $this->actingAs($this->user('uploader'));

        $media = uploadMedia(UploadedFile::fake()->image('عکس.jpg', 1600, 900), 'games', 'توضیح');
        $files = [];
        foreach ($media->path as $key => $path) {
            [$width, $height] = getimagesize(Storage::disk('public')->path($path));
            $files[$key] = ['path' => preg_replace('/[A-Za-z0-9]{40}/', '<hash>', $path), 'size' => "{$width}x{$height}"];
        }
        $small = uploadMedia(UploadedFile::fake()->image('small.png', 100, 100), 'games');
        [$width, $height] = getimagesize(Storage::disk('public')->path($small->path['modal']));

        $cropped = cropper(UploadedFile::fake()->image('avatar.png', 800, 600), 200, 200);

        $this->assertMatchesSnapshot('helpers/uploads', [
            'uploadMedia' => ['name' => $media->name, 'type' => $media->type, 'files' => $files],
            'smaller than the crop size is not enlarged' => "{$width}x{$height}",
            'cropper url' => preg_replace('/[A-Za-z0-9]{40}/', '<hash>', $cropped),
            'cropper without a file' => cropper(null, 10, 10, 'default.png'),
        ], ['INF-04']);
    }
}
