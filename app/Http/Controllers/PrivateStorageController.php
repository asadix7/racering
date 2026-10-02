<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class PrivateStorageController extends Controller
{
    public function index($user_id, $file_name)
    {
        if (auth()->id() == (int)$user_id || auth()->user()->isAdmin()) {
            if (Storage::disk('private')->exists("{$user_id}/{$file_name}")) {
                $file = Storage::disk('private')->path("{$user_id}/{$file_name}");
                return response()->file($file);
            } else {
                abort(404);
            }
        } else {
            abort(403);
        }
    }
}
