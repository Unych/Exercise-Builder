<?php

namespace App\Services\Admin;

use Illuminate\Support\Facades\Storage;

class MediaService
{
    public function upload($file): string
    {
        return $file->store('media', 'public');
    }

    public function delete(string $path): void
    {
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
