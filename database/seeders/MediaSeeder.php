<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MediaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $media = [];

        //Default Thumbnails (generated in all sizes)
        $images = [
            [
                'id'          => 'default',
                'name'        => 'default-thumbnail.png',
                'description' => 'تصویر پیشفرض',
                'type'        => 'png',
                'file'        => 'default-thumbnail.png',
                'drivers'     => ['games', 'competitions', 'blogPosts', 'pages', 'events', 'users'],
            ],
        ];

        foreach ($images as $image) {
            foreach (config('app.media') as $driver_id => $driver) {
                if (!in_array($driver_id, $image['drivers'])) {
                    continue;
                }
                $disk     = Storage::disk(@$driver['disk']);
                $storeIn  = $driver['storeIn'];
                $original = "{$storeIn}/{$image['name']}";
                try {
                    $disk->copy($image['file'], $original);
                } catch (\Exception $e) {
                    //File is already here
                }
                $files = ['original' => $original];
                foreach ((array)@$driver['cropSizes'] as $id => $sizes) {
                    $hashName = getFileName($image['name']);
                    $outPath  = "{$storeIn}/" . $hashName . "-{$sizes['w']}x{$sizes['h']}." . $image['type'];
                    if (!$disk->exists($outPath)) {
                        try {
                            createThumbnail($disk->path($original), $sizes['w'], $sizes['h'], $disk->path($outPath));
                        } catch (\Exception $e) {
                            //Err
                        }
                    }
                    $files[$id] = $outPath;
                }
                $media[] = [
                    'id'          => "{$image['id']}-{$driver_id}",
                    'user_id'     => 1,
                    'name'        => @$image['name'],
                    'description' => @$image['description'],
                    'type'        => @$image['type'],
                    'path'        => json_encode($files),
                ];
            }
        }

        DB::table('media')->insert($media);
    }
}
