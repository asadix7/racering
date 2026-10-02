<?php

namespace App\Http\Controllers;

use App\Models\Identity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PrivateFileController extends Controller
{
    public function show($path)
    {
        $filePath = urldecode($path);
        $filePath = ltrim($filePath, '/'); // اگه هنوز /private/ توش نیست

        if (!Storage::disk('private')->exists($filePath)) {
            abort(404, 'فایل یافت نشد');
        }

        return response()->file(Storage::disk('private')->path($filePath), [
            'Content-Type' => Storage::disk('private')->mimeType($filePath),
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

}
