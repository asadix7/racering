<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PrivatizeIdentityDocuments extends Command
{
    protected $signature = 'identity:privatize-documents';

    protected $description = 'Move identity documents and thumbnails from public uploads to private storage';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('private');
        $failures = 0;
        $moved = 0;

        foreach ($public->allFiles('identify') as $path) {
            try {
                if (!$private->exists($path)) {
                    $stream = $public->readStream($path);
                    if (!is_resource($stream)) {
                        throw new RuntimeException('Could not read the public copy.');
                    }

                    try {
                        if (!$private->put($path, $stream)) {
                            throw new RuntimeException('Could not write the private copy.');
                        }
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                }

                $sourceHash = hash_file('sha256', $public->path($path));
                if (!$sourceHash || $sourceHash !== hash_file('sha256', $private->path($path))) {
                    throw new RuntimeException('Public and private copies differ.');
                }

                if (!$public->delete($path)) {
                    throw new RuntimeException('Could not remove the public copy.');
                }

                $moved++;
            } catch (Throwable $exception) {
                $failures++;
                $this->error($exception->getMessage() . " ({$path})");
            }
        }

        $this->info("Moved {$moved} files. Failures: {$failures}.");

        return $failures ? 1 : 0;
    }
}
