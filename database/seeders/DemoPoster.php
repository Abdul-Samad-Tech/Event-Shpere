<?php

namespace Database\Seeders;

final class DemoPoster
{
    public function __construct(
        private readonly string $boldFont,
        private readonly string $font,
    ) {}

    public static function make(): ?self
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagettftext')) {
            return null;
        }

        $bold = self::fontFile(true);
        $regular = self::fontFile(false);

        if ($bold === null || $regular === null) {
            return null;
        }

        return new self($bold, $regular);
    }

    public function write(string $path, string $title, string $subtitle, string $badge, string $accent): void
    {
        $width = 1280;
        $height = 720;
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, true);

        $navy = imagecolorallocate($image, 7, 26, 40);
        $coral = imagecolorallocate($image, 232, 93, 76);
        $mist = imagecolorallocate($image, 240, 253, 250);
        $white = imagecolorallocate($image, 255, 255, 255);
        [$red, $green, $blue] = $this->hexToRgb($accent);
        $accentColor = imagecolorallocate($image, $red, $green, $blue);

        imagefilledrectangle($image, 0, 0, $width, $height, $navy);
        imagefilledrectangle($image, 0, 0, 28, $height, $coral);
        imagefilledrectangle($image, 980, 0, $width, $height, $accentColor);
        imagefilledellipse($image, 860, 80, 280, 280, imagecolorallocatealpha($image, 255, 255, 255, 115));

        imagettftext($image, 18, 0, 72, 92, $coral, $this->boldFont, 'EVENTSPHERE');
        $this->chip($image, $badge, 72, 130, $accentColor, $white);
        $this->wrapped($image, $title, 42, 72, 250, $white, 860);
        imagettftext($image, 22, 0, 72, $height - 88, $mist, $this->font, $subtitle);

        imagejpeg($image, $path, 90);
        imagedestroy($image);
    }

    private function chip(\GdImage $image, string $label, int $x, int $y, int $fill, int $ink): void
    {
        imagefilledrectangle($image, $x, $y, $x + 220, $y + 42, $fill);
        imagettftext($image, 16, 0, $x + 16, $y + 28, $ink, $this->boldFont, strtoupper($label));
    }

    private function wrapped(\GdImage $image, string $text, int $size, int $x, int $y, int $color, int $maxWidth): void
    {
        $line = '';
        $lines = 0;

        foreach (preg_split('/\s+/', trim($text)) ?: [] as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;
            $box = imagettfbbox($size, 0, $this->boldFont, $candidate);

            if ($line !== '' && abs($box[2] - $box[0]) > $maxWidth) {
                imagettftext($image, $size, 0, $x, $y, $color, $this->boldFont, $line);
                $y += $size + 16;
                $line = $word;
                $lines++;
            } else {
                $line = $candidate;
            }

            if ($lines >= 2) {
                break;
            }
        }

        if ($line !== '' && $lines < 3) {
            imagettftext($image, $size, 0, $x, $y, $color, $this->boldFont, $line);
        }
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    private static function fontFile(bool $bold): ?string
    {
        $windows = $bold ? 'C:\\Windows\\Fonts\\arialbd.ttf' : 'C:\\Windows\\Fonts\\arial.ttf';

        if (is_file($windows)) {
            return $windows;
        }

        $bundled = base_path($bold
            ? 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf'
            : 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');

        return is_file($bundled) ? $bundled : null;
    }
}
