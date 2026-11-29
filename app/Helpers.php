<?php

use App\Models\Options;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

function priceCurrencyCorrection($price, $gateway)
{
    if (in_array($gateway, ['idpay', 'asanpardakht', 'behpardakht', 'sepehr'])) {
        //Rial
        return (int)$price . '0';
    } else {
        //Toman
        return (int)$price;
    }
}
function uploadMedia($uploadedFile, $mediaDriver = null, $description = null)
{
    if (is_string($mediaDriver)) {
        $mediaDriver = config("app.media.{$mediaDriver}");
    }
    $disk               = $mediaDriver['disk']    ?? 'public';
    $storeIn            = $mediaDriver['storeIn'] ?? 'temporary';
    $extension          = $uploadedFile->extension();
    $media              = new \App\Models\Media();
    $media->user_id     = \auth()->id();
    $media->name        = Str::limit($uploadedFile->getClientOriginalName(), 250);
    $media->description = Str::limit($description, 250);
    $media->type        = $extension;
    $original           = $uploadedFile->store($storeIn, $disk);
    $files              = [
        'original' => $original,
    ];
    if (in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp'])) {
        $storage = Storage::disk($disk);
        foreach ((array)@$mediaDriver['cropSizes'] as $id => $sizes) {
            $hashName = getFileName($uploadedFile->hashName());
            $outPath  = "{$storeIn}/" . $hashName . "-{$sizes['w']}x{$sizes['h']}." . $uploadedFile->getClientOriginalExtension();
            createThumbnail($storage->path($original), $sizes['w'], $sizes['h'], $storage->path($outPath));
            $files[$id] = $outPath;
        }
    }
    $media->path = $files;
    $media->save();
    return $media;
}
function getChildList($parentId, $counter = 0): array
{
    $retVal            = [];
    $data              = \App\Models\Category::firstWhere('id', $parentId);
    $data->depth       = $counter;
    $retVal[$parentId] = $data;
    $parents           = \App\Models\Category::where('parent_id', $parentId)->get();
    if (!is_null($parents)) {
        foreach ($parents as $parent) {
            $childs = getChildList($parent->id, $counter + 1);
            if (count($childs) > 0) {
                $retVal = array_merge($retVal, $childs);
            }
        }
    }
    return $retVal;
}
function doShortCodes($content)
{
    $shortcodes = config('app.shortcodes');
    foreach ($shortcodes as $key => $value) {
        $content = str_replace("[{$key}]", $value, $content);
    }
    return $content;
}
function getMenu($parentId)
{
    $result    = [];
    $getChilds = \App\Models\Menu::where('parent_id', $parentId)->get();
    if (!is_null($getChilds)) {
        foreach ($getChilds as $key => $child) {
            $result[$key] = [
                'title' => $child->name,
                'url'   => $child->url,
            ];
            if (!is_null(\App\Models\Menu::firstWhere('parent_id', $child->id))) {
                $result[$key]['items'] = getMenu($child->id);
            }
        }
    }
    return $result;
}
function getSubMenu($parentId, $counter = 0): array
{
    $retVal            = [];
    $data              = \App\Models\Menu::firstWhere('id', $parentId);
    $data->depth       = $counter;
    $retVal[$parentId] = $data;
    $parents           = \App\Models\Menu::where('parent_id', $parentId)->get();
    if (!is_null($parents)) {
        foreach ($parents as $parent) {
            $childs = getSubMenu($parent->id, $counter + 1);
            if (count($childs) > 0) {
                $retVal = array_merge($retVal, $childs);
            }
        }
    }
    return $retVal;
}
function getDomain($url)
{
    $pieces = parse_url($url);
    $domain = isset($pieces['host']) ? $pieces['host'] : '';
    if (preg_match('/(?P<domain>[a-z0-9\-]{1,63}\.[a-z\.]{2,6})$/i', $domain, $regs)) {
        return $regs['domain'];
    }
    return false;
}
function is_english($str)
{
    if (strlen($str) != strlen(utf8_decode($str))) {
        return false;
    } else {
        return true;
    }
}
function has_like($post, $callback = null, $action = 'follow')
{
    $liked = auth()->check() && !is_null($post->likes()->firstWhere(['user_id' => auth()->id(), 'action' => $action]));
    return $liked ? is_null($callback) ? $liked : $callback : $liked;
}
function cropper($picture, $width, $height, $default = null, $disk = "public", $path = 'img')
{
    if (!is_null($picture)) {
        $public   = Storage::disk($disk);
        $original = $picture->store("{$path}", $disk);
        $hashName = getFileName($picture->hashName());
        $outPath  = "{$path}/" . $hashName . "_{$width}-{$height}." . $picture->getClientOriginalExtension();
        createThumbnail($public->path($original), $width, $height, $public->path($outPath));
        $picture = getUploadDir() . $outPath;
    } elseif (!is_null($default)) {
        $picture = $default;
    }
    return $picture;
}
function getBanner($key): string // example Key : blog.first
{
    $key = "app.theme.banners.{$key}";
    if (config()->has($key) && config($key . '.active')) {
        $banner = collect(config($key));
        return "<a href='{$banner->get('url')}'><img style='width:100%' src='{$banner->get('picture')}'></a>";
    } else {
        return '';
    }
}
function createThumbnail($path, $width, $height, $outPath, $canvas = false, $increaseSize = false): \Intervention\Image\Image
{
    if ($canvas) {
        $originalImage = Intervention\Image\Facades\Image::make($path);
        $img           = Intervention\Image\Facades\Image::canvas($originalImage->width(), $originalImage->height());
        $img->fill('#ffffff');
        $img->insert($path);
    } else {
        $img = Intervention\Image\Facades\Image::make($path);
    }
    if (!$increaseSize) {
        $img->fit($width, $height, function ($constraint) {
            $constraint->upsize();
        });
    } else {
        $img->fit($width, $height);
    }
    return $img->save($outPath);
}
function morphName($morphableType)
{
    return (new $morphableType())->getMorphClass();
}
function limit_text($text, $limit)
{
    $string = strip_tags($text);
    if (strlen($string) > $limit) {
        // truncate string
        $stringCut = substr($string, 0, $limit);
        $endPoint  = strrpos($stringCut, ' ');

        //if the string doesn't contain any space then it will cut without word basis.
        $string = $endPoint ? substr($stringCut, 0, $endPoint) : substr($stringCut, 0);
        $string .= '...';
    }
    return $string;
}
function censorText($string)
{
    if (is_numeric($string)) {
        $offset = 3;
        $count  = 5;
    } else {
        $offset = 4;
        $count  = strlen($string) - $offset - 7;
    }
    $output = substr_replace($string, str_repeat('*', $count), $offset, $count);
    echo $output;
}
function getUploadDir(): string
{
    return \Illuminate\Support\Facades\URL::to(config('app.uploads_folder')) . '/';
}
function isImage($path)
{
    if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
        return false;
    }
    $fileDetails = getimagesize(array_key_first(config('filesystems.links')) . '/' . $path);
    $fileType    = $fileDetails[2];
    $imageTypes = [IMAGETYPE_GIF, IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_BMP, IMAGETYPE_WBMP];
    if (defined('IMAGETYPE_WEBP')) {
        $imageTypes[] = IMAGETYPE_WEBP;
    }
    if (!in_array($fileType, $imageTypes, true)) {
        return false;
    }
    return true;
}
function number2string($number)
{
    return collect(['صفرم', 'اول', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم', 'هفتم', 'هشتم', 'نهم', 'دهم', 'یازدهم', 'دوازدهم', 'سیزدهم', 'چهاردهم', 'پانزدهم', 'شانزدهم', 'هفدهم', 'هجدهم', 'نوزدهم', 'بیستم'])->get($number);
}
function convert2english($string)
{
    $newNumbers     = range(0, 9);
    $persianDecimal = ['&#1776;', '&#1777;', '&#1778;', '&#1779;', '&#1780;', '&#1781;', '&#1782;', '&#1783;', '&#1784;', '&#1785;'];
    $arabicDecimal  = ['&#1632;', '&#1633;', '&#1634;', '&#1635;', '&#1636;', '&#1637;', '&#1638;', '&#1639;', '&#1640;', '&#1641;'];
    $arabic         = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $persian        = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $string         = str_replace($persianDecimal, $newNumbers, $string);
    $string         = str_replace($arabicDecimal, $newNumbers, $string);
    $string         = str_replace($arabic, $newNumbers, $string);
    return str_replace($persian, $newNumbers, $string);
}
function convert2persian($string)
{
    $search  = ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9", "ی"];
    $replace = ["۰", "۱", "۲", "۳", "۴", "۵", "۶", "۷", "۸", "۹", "ي"];
    return str_replace($search, $replace, $string);
}
function getImage($pictures, $index = -1, $type = 'original', $getOptions = false)
{
    //Validations
    if (!is_array($pictures)) {
        $pictures = json_decode($pictures, true);
    }

    if (!is_array($pictures)) {
        return false;
    }

    if (count($pictures) === 0) {
        return null;
    }

    $pictureSizes = array_slice($pictures, $index, 1);

    //Conditions
    if (isset($pictureSizes[0][$type])) {
        return getUploadDir() . $pictureSizes[0][$type];
    } elseif ($type === '*') {
        //all Sizes
        $result = [];
        foreach ($pictureSizes[0] as $typeKey => $picture) {
            if ($typeKey !== 'options') {
                $result[$typeKey] = getUploadDir() . $picture;
            } elseif ($getOptions) {
                $result[$typeKey] = $picture;
            }
        }
        return $result;
    } elseif (isset($pictureSizes[0]['original'])) {
        return getUploadDir() . $pictureSizes[0]['original'];
    } else {
        return false;
    }
}
function slugify($string, $separator = '-')
{
    $_transliteration = ["/ö|œ/"          => "e",
        "/ü/"                             => "e",
        "/Ä/"                             => "e",
        "/Ü/"                             => "e",
        "/Ö/"                             => "e",
        "/À|Á|Â|Ã|Å|Ǻ|Ā|Ă|Ą|Ǎ/"           => "",
        "/à|á|â|ã|å|ǻ|ā|ă|ą|ǎ|ª/"         => "",
        "/Ç|Ć|Ĉ|Ċ|Č/"                     => "",
        "/ç|ć|ĉ|ċ|č/"                     => "",
        "/Ð|Ď|Đ/"                         => "",
        "/ð|ď|đ/"                         => "",
        "/È|É|Ê|Ë|Ē|Ĕ|Ė|Ę|Ě/"             => "",
        "/è|é|ê|ë|ē|ĕ|ė|ę|ě/"             => "",
        "/Ĝ|Ğ|Ġ|Ģ/"                       => "",
        "/ĝ|ğ|ġ|ģ/"                       => "",
        "/Ĥ|Ħ/"                           => "",
        "/ĥ|ħ/"                           => "",
        "/Ì|Í|Î|Ï|Ĩ|Ī| Ĭ|Ǐ|Į|İ/"          => "",
        "/ì|í|î|ï|ĩ|ī|ĭ|ǐ|į|ı/"           => "",
        "/Ĵ/"                             => "",
        "/ĵ/"                             => "",
        "/Ķ/"                             => "",
        "/ķ/"                             => "",
        "/Ĺ|Ļ|Ľ|Ŀ|Ł/"                     => "",
        "/ĺ|ļ|ľ|ŀ|ł/"                     => "",
        "/Ñ|Ń|Ņ|Ň/"                       => "",
        "/ñ|ń|ņ|ň|ŉ/"                     => "",
        "/Ò|Ó|Ô|Õ|Ō|Ŏ|Ǒ|Ő|Ơ|Ø|Ǿ/"         => "",
        "/ò|ó|ô|õ|ō|ŏ|ǒ|ő|ơ|ø|ǿ|º/"       => "",
        "/Ŕ|Ŗ|Ř/"                         => "",
        "/ŕ|ŗ|ř/"                         => "",
        "/Ś|Ŝ|Ş|Ș|Š/"                     => "",
        "/ś|ŝ|ş|ș|š|ſ/"                   => "",
        "/Ţ|Ț|Ť|Ŧ/"                       => "",
        "/ţ|ț|ť|ŧ/"                       => "",
        "/Ù|Ú|Û|Ũ|Ū|Ŭ|Ů|Ű|Ų|Ư|Ǔ|Ǖ|Ǘ|Ǚ|Ǜ/" => "",
        "/ù|ú|û|ũ|ū|ŭ|ů|ű|ų|ư|ǔ|ǖ|ǘ|ǚ|ǜ/" => "",
        "/Ý|Ÿ|Ŷ/"                         => "",
        "/ý|ÿ|ŷ/"                         => "",
        "/Ŵ/"                             => "",
        "/ŵ/"                             => "",
        "/Ź|Ż|Ž/"                         => "",
        "/ź|ż|ž/"                         => "",
        "/Æ|Ǽ/"                           => "E",
        "/ß/"                             => "s",
        "/Ĳ/"                             => "J",
        "/ĳ/"                             => "j",
        "/Œ/"                             => "E",
        "/ƒ/"                             => ""];
    $quotedReplacement = preg_quote($separator, '/');
    $merge             = [
        '/[^\s\p{Zs}\p{Ll}\p{Lm}\p{Lo}\p{Lt}\p{Lu}\p{Nd}]/mu'              => ' ',
        '/[\s\p{Zs}]+/mu'                                                  => $separator,
        sprintf('/^[%s]+|[%s]+$/', $quotedReplacement, $quotedReplacement) => '',
    ];
    $map = $_transliteration + $merge;
    unset($_transliteration);
    return \Illuminate\Support\Str::lower(preg_replace(array_keys($map), array_values($map), $string));
}
function isJson($string)
{
    json_decode($string);
    return (json_last_error() == JSON_ERROR_NONE);
}
function toArray($json)
{
    $array = json_decode($json, true);
    return $array;
}

function getFileName($fileName)
{
    //remove Mime Type
    return preg_replace('/\\.[^.\\s]{3,4}$/', '', $fileName);
}
function ifNotNull($variable, $printValue = false, $elsePrintValue = false)
{
    if (!is_null($variable)) {
        if ($printValue) {
            return $printValue;
        } elseif ($elsePrintValue) {
            return $elsePrintValue;
        } else {
            return $variable;
        }
    } else {
        return '';
    }
}
function provinces($country_id)
{
    $data = \App\Models\Province::where('country_id', '=', $country_id)->get();
    return $data;
}
function cities($province_id)
{
    $data = \App\Models\City::where('province_id', '=', $province_id)->get();
    return $data;
}
function tabSelector($status, $tab)
{
    if ($status != null) {
        if (isset($status['returnTo'])) {
            if ($status['returnTo'] == $tab) {
                return ' active';
            }
        } elseif ($tab == "about") {
            return ' active';
        }
    } elseif ($tab == "about") {
        return ' active';
    }
    return false;
}
function estimatedReadingTime($content, $seconds = false, $justNumber = false): string
{
    $word   = str_word_count(strip_tags($content));
    $m      = ceil($word / 200);
    $result = $m;
    if (!$justNumber) {
        $result .= " دقیقه";
    }

    if ($seconds) {
        $s = ceil($word % 200 / (200 / 60));
        if ($justNumber) {
            $result .= $s;
        } else {
            $result .= ' و ' . $s . ' ثانیه';
        }
    }
    return $result;
}
function getAdmins()
{
    return \App\Models\User::where('type', '1')->get();
}
function isLogin()
{
    return \Illuminate\Support\Facades\Auth::check();
}

function currentUser()
{
  return  isLogin()  ?  auth()->user()->id  :  0 ;
}


function Gdate($data)
{
    return (new Jalalian(...$data))->toCarbon();
}

function Pdate($date)
{
    return  verta($date)->format('H:i - Y/n/j');
}
function PdateFormat($date, $format = "Y/n/j - H:i ")
{
    return  verta($date)->format($format);
}
function changeToDatePickerFormat($date)
{
    return  str_replace("-","/",$date);
}
function JustPDate($date)
{
    return  verta($date)->format('Y/n/j');
}
function JustPTime($date)
{
    return  verta($date)->format('H:i:s');
}
function isAdmin()
{
    return auth()->check() && auth()->user()->isAdmin();
}
function getAdminUsers()
{
    $adminType = \App\Enums\UserTypes::adminCases();
    return \App\Models\User::query()->select("id")->whereIn("type",$adminType)->get()->toArray();
}



function isValidUuid($uuid)
{
    if (!is_string($uuid) || (preg_match('/^[a-f\d]{8}(-[a-f\d]{4}){4}[a-f\d]{8}$/i', $uuid) !== 1)) {
        return false;
    }

    return true;
}



function showme($object, $kill = true)
{
    echo '<meta http-equiv="Content-Type" content="text/html" charset="utf-8" /><pre style="text-align: left;">';
    print_r($object);
    echo '</pre><br />';
    if ($kill) {
        die('END');
    }
    return ($object);
}

function is_phone_active()
{
    return auth()->user()->phone_verified_at ?: auth()->user()->isSuperAdmin();
}
function is_email_active()
{
    return auth()->user()->email_verified_at;
}
function allow_to_create_tournaments()
{
    //disAllow check  authentication
    //disAllow 1
    // allow 0

    if (Options::firstWhere('key', 'active_authentication')->value ?? 0 == 1) {
        return  true;
    }

    return auth()->user()->identified() && auth()->user()->phone_verified_at;
}
function generateNDigitRandomNumber($length)
{
    return mt_rand(pow(10, ($length - 1)), pow(10, $length) - 1);
}



function array_merge_override(array $defaultSettings, array $userSettings): array
{
    foreach ($userSettings as $key => $value) {
        if (is_array($value) && isset($defaultSettings[$key]) && is_array($defaultSettings[$key])) {
            // اگر هر دو مقدار آرایه هستند، به صورت بازگشتی آنها را ادغام کن
            $defaultSettings[$key] = array_merge_override($defaultSettings[$key], $value);
        } else {
            // مقدار جدید را جایگزین کن
            $defaultSettings[$key] = $value;
        }
    }

    return $defaultSettings;
}


function price_filter ($price){
    return filter_var($price, FILTER_SANITIZE_NUMBER_INT);
}


if (!function_exists('abortTo')) {
    function abortTo($to = '/')
    {
        throw new \Illuminate\Http\Exceptions\HttpResponseException(redirect($to));
    }
}


if (!function_exists('search_console_meta')) {
    function get_search_console_meta()
    {
        return Options::where('key', "search_console_meta")->first()->value ?? '';
    }
}
if (!function_exists('get_analytics_meta')) {
    function get_analytics_meta()
    {
        return Options::where('key', "analytics_meta")->first()->value ?? '';
    }
}
