<?php

namespace App\Http\Controllers;

use App\Models\Identity;
use Illuminate\Support\Facades\Storage;

class PrivateStorageController extends Controller
{
    public function index($user_id, $file_name)
    {
        $this->authorizeOwnerOrReviewer($user_id);

        return $this->privateFile("{$user_id}/{$file_name}");
    }

    public function identity(Identity $identity, string $variant)
    {
        $this->authorizeOwnerOrReviewer($identity->user_id);

        $path = $identity->mediaUrl($variant);
        abort_unless(is_string($path) && $path !== '', 404);

        $path = preg_replace('#^/?(?:uploads|private)/#', '', $path);
        $owner = preg_quote((string) $identity->user_id, '#');
        abort_unless(preg_match("#^(?:identify/)?{$owner}/[^/\\\\]+$#D", $path), 404);
        abort_if(in_array(basename($path), ['.', '..'], true), 404);

        // Documents uploaded before the private disk stay in public uploads until identity:privatize-documents runs
        $onlyPublic = str_starts_with($path, 'identify/') && !Storage::disk('private')->exists($path);

        return $this->privateFile($path, $onlyPublic ? 'public' : 'private');
    }

    private function authorizeOwnerOrReviewer($ownerId): void
    {
        $user = auth()->user();
        abort_unless(
            (string) $user->id === (string) $ownerId
                || $user->isSuperAdmin()
                || ($user->isAdmin() && $user->checkPermissionTo('admin.users.edit')),
            403
        );
    }

    private function privateFile(string $path, string $disk = 'private')
    {
        $storage = Storage::disk($disk);
        abort_unless($storage->exists($path), 404);

        return response()->file($storage->path($path), ['Cache-Control' => 'private, no-store']);
    }
}
