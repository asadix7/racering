<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TestAPI extends Controller
{
    public function upload(Request $request)
    {
        $validations = [
            'file' => ['file', 'mimes:png,jpg,pdf,doc,docx,zip,rar,7z,mp3', 'max:10240'],
        ];
        $validator = Validator::make($request->all(), $validations);
        $results   = [];
        if ($validator->fails()) {
            $error          = $validator->messages()->first();
            $results['ok']  = false;
            $results['err'] = $error;
        } else {
            $file           = $request->file('file');
            $path           = $file->store('trash', 'public');
            $results['ok']  = true;
            $results['url'] = getUploadDir() . $path;
        }
        return $results;
    }
}
