<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ResponsiveImageService
{
    /**
     * Candidate widths for generated WebP variants, smallest first.
     * The original file is always appended as the largest candidate.
     *
     * @var list<int>
     */
    private const WIDTHS = [480, 768, 1280];

    private const WEBP_QUALITY = 82;

    private const DISK = 'public';

    /**
     * Build a srcset for an event cover. Returns null when the event
     * has no cover or no usable candidates exist.
     */
    public function coverSrcset(Event $event): ?string
    {
        $path = $event->cover_image;

        if (is_string($path) && $path !== '' && Storage::disk(self::DISK)->exists($path)) {
            return $this->srcsetForDiskPath($path);
        }

        return $this->srcsetForMediaCover($event);
    }

    private function srcsetForDiskPath(string $path): ?string
    {
        $absolute = Storage::disk(self::DISK)->path($path);

        if (! is_file($absolute)) {
            return null;
        }

        $size = @getimagesize($absolute);

        if ($size === false) {
            return null;
        }

        [$sourceWidth] = $size;
        $candidates = [];

        foreach (self::WIDTHS as $width) {
            if ($width >= $sourceWidth) {
                continue;
            }

            $variantUrl = $this->variantUrl($path, $width);

            if ($variantUrl === null) {
                continue;
            }

            $candidates[] = $variantUrl.' '.$width.'w';
        }

        $originalUrl = Storage::disk(self::DISK)->url($path);
        $candidates[] = $originalUrl.' '.$sourceWidth.'w';

        return implode(', ', $candidates);
    }

    private function srcsetForMediaCover(Event $event): ?string
    {
        $media = $event->getFirstMedia('cover');

        if ($media === null) {
            return null;
        }

        $candidates = [];

        if ($media->hasGeneratedConversion('thumb')) {
            $candidates[] = $media->getUrl('thumb').' 800w';
        }

        $width = $media->width;

        if (is_int($width) && $width > 0) {
            $candidates[] = $media->getUrl().' '.$width.'w';
        }

        return $candidates === [] ? null : implode(', ', $candidates);
    }

    /**
     * Return the public URL of the WebP variant at the given width,
     * generating it on first use. Returns null when generation fails.
     */
    private function variantUrl(string $path, int $width): ?string
    {
        $variantPath = $this->variantPath($path, $width);
        $disk = Storage::disk(self::DISK);

        if (! $disk->exists($variantPath)) {
            if (! $this->generateVariant($path, $width)) {
                return null;
            }
        }

        return $disk->url($variantPath);
    }

    private function variantPath(string $path, int $width): string
    {
        return 'covers/variants/'.md5($path).'/w'.$width.'.webp';
    }

    private function generateVariant(string $path, int $width): bool
    {
        $source = Storage::disk(self::DISK)->path($path);

        if (! is_file($source)) {
            return false;
        }

        try {
            $image = @imagecreatefromstring((string) file_get_contents($source));

            if ($image === false) {
                return false;
            }

            $sourceWidth = imagesx($image);
            $sourceHeight = imagesy($image);
            $targetHeight = (int) round($sourceHeight * ($width / $sourceWidth));

            $resized = imagescale($image, $width, $targetHeight);
            imagedestroy($image);

            if ($resized === false) {
                return false;
            }

            $variantPath = $this->variantPath($path, $width);
            $absolute = Storage::disk(self::DISK)->path($variantPath);
            $directory = dirname($absolute);

            if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
                imagedestroy($resized);

                return false;
            }

            $written = imagewebp($resized, $absolute, self::WEBP_QUALITY);
            imagedestroy($resized);

            return $written;
        } catch (Throwable) {
            return false;
        }
    }
}
