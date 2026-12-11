<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class EventoImageService
{
    public function store(UploadedFile $image): string
    {
        $path = $image->store('eventos', 'public');

        if (! $path) {
            throw new RuntimeException('No fue posible almacenar la imagen.');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        $disk = Storage::disk('public');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('No fue posible eliminar la imagen anterior.');
        }
    }
}
