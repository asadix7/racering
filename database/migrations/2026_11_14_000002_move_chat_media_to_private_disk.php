<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MoveChatMediaToPrivateDisk extends Migration
{
    public function up()
    {
        $public  = Storage::disk('public');
        $private = Storage::disk('private');

        DB::table('messages')->whereIn('contentType', ['photo', 'video', 'audio', 'document'])->orderBy('created_at')->each(function ($row) use ($public, $private) {
            $content = json_decode($row->message, true);
            if (!is_array($content) || isset($content['path'])) {
                return;
            }

            $original = $content['photo']['original'] ?? $content['original'] ?? null;
            $preview  = $content['photo']['preview'] ?? null;
            // Match on the "chats/..." segment so a changed domain/scheme/uploads folder still resolves.
            $toPath   = fn ($url) => $url && preg_match('#(?:^|/)(chats/(?:photos|videos|audios|documents)/[^/?\#]+)$#', $url, $m) ? $m[1] : null;

            $paths = ['path' => $toPath($original), 'preview_path' => $toPath($preview)];
            foreach ($paths as $key => $rel) {
                if (!$rel || strpos($rel, 'chats/') !== 0 || strpos($rel, '..') !== false) {
                    unset($paths[$key]);
                    continue;
                }
                if ($public->exists($rel)) {
                    $private->put($rel, $public->get($rel));
                    $public->delete($rel);
                }
            }

            if (!isset($paths['path'])) {
                return; // Not a local chat file; leave the message untouched.
            }

            $url = fn ($variant) => route('chat.media', ['message' => $row->id, 'variant' => $variant]);
            if ($row->contentType === 'photo') {
                $content['photo'] = ['preview' => $url('preview'), 'original' => $url('original')];
            } else {
                $content['original'] = $url('original');
            }
            DB::table('messages')->where('id', $row->id)->update(['message' => json_encode($content + $paths)]);
        });

        // Sweep remaining files (e.g. of deleted messages) out of the public folder.
        foreach ($public->allFiles('chats') as $file) {
            if (basename($file) !== '.htaccess' && strpos($file, '..') === false) {
                $private->put($file, $public->get($file));
                $public->delete($file);
            }
        }
    }

    public function down()
    {
        // Irreversible: files are intentionally kept private.
    }
}
