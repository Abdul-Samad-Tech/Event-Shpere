<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DummyEventMediaSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private array $galleryLabels = [
        'Opening Session',
        'Live Moments',
        'Audience Highlights',
    ];

    public function run(): void
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagettftext')) {
            $this->command?->error('PHP GD with FreeType is required to create dummy event images.');

            return;
        }

        $fontBold = 'C:\\Windows\\Fonts\\arialbd.ttf';
        $font = 'C:\\Windows\\Fonts\\arial.ttf';

        if (! is_file($fontBold) || ! is_file($font)) {
            $this->command?->error('Arial fonts were not found, so dummy posters could not be drawn.');

            return;
        }

        $events = Event::query()->with('category')->get();

        if ($events->isEmpty()) {
            $this->command?->error('No events found. Run SampleEventsSeeder first.');

            return;
        }

        $staging = storage_path('app/dummy-images');

        if (! is_dir($staging)) {
            mkdir($staging, 0777, true);
        }

        foreach ($events as $event) {
            $color = filled($event->category?->color) ? (string) $event->category->color : '#0f766e';
            $slug = $event->slug;

            $coverPath = $staging.DIRECTORY_SEPARATOR.$slug.'-cover.jpg';
            $this->renderPoster(
                $coverPath,
                $event->title,
                $event->venue,
                'Cover',
                $color,
                $fontBold,
                $font,
                1280,
                720,
            );

            Storage::disk('public')->put('covers/'.$slug.'.jpg', (string) file_get_contents($coverPath));
            $event->update(['cover_image' => 'covers/'.$slug.'.jpg']);

            $event->clearMediaCollection('gallery');

            foreach ($this->galleryLabels as $index => $label) {
                $fileName = $slug.'-gallery-'.($index + 1).'.jpg';
                $galleryPath = $staging.DIRECTORY_SEPARATOR.$fileName;
                $this->renderPoster(
                    $galleryPath,
                    $event->title,
                    $label,
                    'Gallery '.($index + 1),
                    $this->shiftHex($color, ($index + 1) * 28),
                    $fontBold,
                    $font,
                    1200,
                    800,
                );

                $event->addMedia($galleryPath)
                    ->usingName($event->title.' — '.$label)
                    ->usingFileName($fileName)
                    ->toMediaCollection('gallery');
            }
        }

        $this->command?->info('Dummy cover and gallery images created for '.$events->count().' events.');
    }

    private function renderPoster(
        string $path,
        string $title,
        string $subtitle,
        string $badge,
        string $hex,
        string $fontBold,
        string $font,
        int $width,
        int $height,
    ): void {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, true);

        [$red, $green, $blue] = $this->hexToRgb($hex);
        $background = imagecolorallocate($image, $red, $green, $blue);
        imagefilledrectangle($image, 0, 0, $width, $height, $background);

        $glow = imagecolorallocatealpha($image, 255, 255, 255, 108);
        imagefilledellipse($image, (int) ($width * 0.86), (int) ($height * 0.12), 460, 460, $glow);
        imagefilledellipse($image, (int) ($width * 0.08), (int) ($height * 0.9), 280, 280, $glow);

        $white = imagecolorallocate($image, 255, 255, 255);
        $ink = imagecolorallocatealpha($image, 7, 26, 40, 40);
        imagefilledrectangle($image, 64, 64, 320, 118, $ink);
        imagettftext($image, 18, 0, 86, 100, $white, $fontBold, strtoupper($badge));

        $this->drawWrappedText($image, $title, $fontBold, 46, 72, 250, $white, $width - 160);
        imagettftext($image, 22, 0, 72, $height - 96, $white, $font, $subtitle);
        imagettftext($image, 16, 0, 72, $height - 52, $white, $fontBold, 'EVENTSPHERE');

        imagejpeg($image, $path, 90);
        imagedestroy($image);
    }

    private function drawWrappedText(
        \GdImage $image,
        string $text,
        string $font,
        int $size,
        int $x,
        int $y,
        int $color,
        int $maxWidth,
    ): void {
        $line = '';

        foreach (preg_split('/\s+/', trim($text)) ?: [] as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;
            $box = imagettfbbox($size, 0, $font, $candidate);
            $lineWidth = abs($box[2] - $box[0]);

            if ($line !== '' && $lineWidth > $maxWidth) {
                imagettftext($image, $size, 0, $x, $y, $color, $font, $line);
                $y += $size + 18;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }

        if ($line !== '') {
            imagettftext($image, $size, 0, $x, $y, $color, $font, $line);
        }
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    private function shiftHex(string $hex, int $amount): string
    {
        [$red, $green, $blue] = $this->hexToRgb($hex);

        return sprintf(
            '#%02x%02x%02x',
            max(0, min(255, $red + $amount)),
            max(0, min(255, $green + (int) ($amount / 2))),
            max(0, min(255, $blue - (int) ($amount / 3))),
        );
    }
}
