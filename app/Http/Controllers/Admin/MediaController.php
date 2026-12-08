<?php

namespace App\Http\Controllers\Admin;
ini_set('max_execution_time', 300);
use App\Http\Controllers\Controller;
use App\Models\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class MediaController extends Controller
{
    public function uploadImages(Request $request)
    {
        try {
            $sectionsMap = [
                'games' => ['folder' => 'games/photos', 'optionKey' => 'gamePictures'],
                'blog'  => ['folder' => 'blog/photos', 'optionKey' => 'blogPostPictures'],
                'pages' => ['folder' => 'pages', 'optionKey' => 'pagePictures'],
            ];
            // Check if section is valid
            if (!array_key_exists($request->section, $sectionsMap)) {
                return response()->json(['ok' => false, 'result' => 'پارامتر section ارسال نشده'])->setStatusCode(503);
            }
            $folderName = $sectionsMap[$request->section]['folder'];
            $optionKey  = $sectionsMap[$request->section]['optionKey'];
            //Store File
            if ($request->hasFile('file') && $request->file('file')->isValid()) {
                $options        = Options::where('key', '=', $optionKey)->first();
                $pictureOptions = json_decode($options->value, true);
                $cropSizes      = $pictureOptions['cropSizes'];
                $validator      = Validator::make($request->all(), ['file' => "max:{$pictureOptions['maxSize']}|image"]);

                if (count(json_decode($request->gallery, true)) >= $pictureOptions['maxCount']) {
                    return response()->json(['ok' => false, 'result' => 'شما حداکثر تصاویر مجاز را آپلود کرده اید'])->setStatusCode(503);
                }

                if (!$validator->fails()) {
                    //Store Original Image
                    $public     = Storage::disk("public");
                    $path       = request()->file('file')->store($folderName, 'public');
                    $savedFiles = ['original' => $path];
                    //Create Thumbnails
                    $keys    = array_keys($cropSizes);
                    $count   = count($keys) - 1;
                    $counter = 0;
                    while ($counter <= $count) {
                        $size     = $cropSizes[$keys[$counter]];
                        $hashName = getFileName(request()->file('file')->hashName());
                        $outPath  = $folderName . '/' . $hashName . '-' . $keys[$counter] . '.' . $request->file->getClientOriginalExtension();
                        if (createThumbnail($public->path($path), $size['w'], $size['h'], $public->path($outPath))) {
                            $savedFiles[$keys[$counter]] = $outPath;
                        }
                        $counter++;
                    }
                    return response()->json(['ok' => true, 'result' => $savedFiles]);
                }

                return response()->json(['ok' => false, 'result' => 'حجم فایل آپلود شده از حد مجاز بیشتر است'])->setStatusCode(503);
            }

            return response()->json(['ok' => false, 'result' => 'فایل معتبر نمیباشد'])->setStatusCode(503);

        }catch (\Exception $exception){
            return response()->json(['ok' => false, 'result' => $exception->getMessage()])->setStatusCode(503);

        }


    }



    private function storeFileAndThumbnails($file, $folderName, $cropSizes)
    {
        $public = Storage::disk("public");

        // Store the original image
        $path = $file->store($folderName, 'public');
        $savedFiles = ['original' => $path];

        // Create thumbnails
        foreach ($cropSizes as $key => $size) {
            $hashName = getFileName($file->hashName());
            $outPath  = $folderName . '/' . $hashName . '-' . $key . '.' . $file->getClientOriginalExtension();

            if ($this->createThumbnail($public->path($path), $size['w'], $size['h'], $public->path($outPath))) {
                $savedFiles[$key] = $outPath;
            }
        }

        return $savedFiles;
    }

    private function createThumbnail($source, $width, $height, $destination)
    {
        // Your logic to create a thumbnail
        // You can use Intervention Image or any other library to resize images
        return \Intervention\Image\ImageManager::gd(autoOrientation: false)->read($source)->resize($width, $height)->save($destination);
    }

}

