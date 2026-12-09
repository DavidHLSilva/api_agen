<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class EventoImageService
{
    public function store(UploadedFile $image): string
    {
        $contents = file_get_contents($image->getRealPath());

        if ($contents === false) {
            throw new RuntimeException('No fue posible leer la imagen cargada.');
        }

        $resource = imagecreatefromstring($contents);

        if ($resource === false) {
            throw new RuntimeException('El contenido de la imagen no es válido.');
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'evento-');

        if ($temporaryPath === false) {
            imagedestroy($resource);
            throw new RuntimeException('No fue posible preparar la imagen.');
        }

        imagepalettetotruecolor($resource);
        imagealphablending($resource, true);
        imagesavealpha($resource, true);

        $written = imagewebp($resource, $temporaryPath, 85);
        imagedestroy($resource);

        if (! $written) {
            @unlink($temporaryPath);
            throw new RuntimeException('No fue posible convertir la imagen a WebP.');
        }

        $webpContents = file_get_contents($temporaryPath);
        @unlink($temporaryPath);

        if ($webpContents === false) {
            throw new RuntimeException('No fue posible leer la imagen convertida.');
        }

        $path = 'eventos/'.Str::uuid().'.webp';

        if (! Storage::disk('public')->put($path, $webpContents)) {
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
