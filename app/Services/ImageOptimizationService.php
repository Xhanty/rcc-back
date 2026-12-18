<?php

namespace App\Services;

use Filament\Forms\Components\BaseFileUpload;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class ImageOptimizationService
{
    private const MAX_DIMENSION = 1920;

    private const WEBP_QUALITY = 82;

    /**
     * Optimiza y guarda automáticamente imágenes (redimensionando a máx. 1920px y convirtiendo a WebP).
     * Para videos, GIFs, SVGs, PDFs o ante cualquier fallo, usa el guardado estándar de Filament.
     */
    public function storeOptimizedOrDefault(BaseFileUpload $component, TemporaryUploadedFile $file): ?string
    {
        try {
            if (! $file->exists()) {
                return null;
            }
        } catch (Throwable) {
            return null;
        }

        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            return $component->saveUploadedFile($file);
        }

        $mime = strtolower((string) $file->getMimeType());
        if (! in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true)) {
            return $component->saveUploadedFile($file);
        }

        $realPath = $file->getRealPath();
        if (! is_string($realPath) || ! is_file($realPath)) {
            return $component->saveUploadedFile($file);
        }

        try {
            $optimizedBinary = $this->optimizeToWebp($realPath, $mime);
            if ($optimizedBinary === null) {
                return $component->saveUploadedFile($file);
            }

            // Si ya era WebP y el archivo original era aún más liviano, conservamos el original
            $originalSize = @filesize($realPath);
            if ($mime === 'image/webp' && $originalSize !== false && strlen($optimizedBinary) >= $originalSize) {
                return $component->saveUploadedFile($file);
            }

            $baseName = pathinfo($component->getUploadedFileNameForStorage($file), PATHINFO_FILENAME);
            $safeName = (filled($baseName) ? $baseName : Str::ulid()->toBase32()) . '.webp';
            $directory = trim((string) $component->getDirectory(), '/');
            $targetPath = $directory !== '' ? "{$directory}/{$safeName}" : $safeName;

            $disk = $component->getDisk();
            $visibility = $component->getVisibility();

            $stored = $disk->put($targetPath, $optimizedBinary, [
                'visibility' => $visibility,
            ]);

            if (! $stored) {
                return $component->saveUploadedFile($file);
            }

            if ($visibility === 'public') {
                rescue(fn () => $disk->setVisibility($targetPath, 'public'), report: false);
            }

            return $targetPath;
        } catch (Throwable) {
            return $component->saveUploadedFile($file);
        }
    }

    /**
     * Convierte y comprime una imagen raster (JPEG/PNG/WebP) a WebP en memoria.
     */
    protected function optimizeToWebp(string $path, string $mime): ?string
    {
        $image = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => false,
        };

        if (! $image) {
            return null;
        }

        try {
            if (in_array($mime, ['image/jpeg', 'image/jpg'], true)) {
                $image = $this->fixExifOrientation($image, $path);
            }

            if (! imageistruecolor($image)) {
                imagepalettetotruecolor($image);
            }

            imagealphablending($image, true);
            imagesavealpha($image, true);

            $width = imagesx($image);
            $height = imagesy($image);

            if ($width <= 0 || $height <= 0) {
                return null;
            }

            $maxSide = max($width, $height);
            if ($maxSide > self::MAX_DIMENSION) {
                $ratio = self::MAX_DIMENSION / $maxSide;
                $newWidth = max(1, (int) round($width * $ratio));
                $newHeight = max(1, (int) round($height * $ratio));

                $resized = imagecreatetruecolor($newWidth, $newHeight);
                if ($resized) {
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                    imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);

                    imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                    imagedestroy($image);
                    $image = $resized;
                }
            }

            ob_start();
            $ok = imagewebp($image, null, self::WEBP_QUALITY);
            $binary = ob_get_clean();

            return ($ok && is_string($binary) && $binary !== '') ? $binary : null;
        } finally {
            imagedestroy($image);
        }
    }

    /**
     * Corrige la rotación EXIF en fotos tomadas desde celulares (iPhone/Android).
     */
    protected function fixExifOrientation(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = @imagerotate($image, $angle, 0);
        if ($rotated instanceof \GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
