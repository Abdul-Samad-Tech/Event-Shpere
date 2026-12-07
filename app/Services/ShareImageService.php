<?php

namespace App\Services;

use App\Constants\AppConstant;
use App\Constants\RecapConstant;
use App\Constants\RouteConstant;
use App\Constants\ShareConstant;
use App\Models\Event;
use App\Models\User;
use App\Support\DisplayTime;
use App\Types\EventRecapSnapshot;
use App\Types\ShareMeta;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ShareImageService
{
    public function meta(Event $event): ShareMeta
    {
        $title = $event->title.' · '.AppConstant::APP_NAME;

        return new ShareMeta(
            title: $title,
            description: $this->description($event),
            url: route(RouteConstant::EVENTS_SHOW, $event),
            image: route(RouteConstant::EVENTS_SHARE_IMAGE, $event),
        );
    }

    public function homeMeta(): ShareMeta
    {
        return new ShareMeta(
            title: AppConstant::APP_NAME.' — '.AppConstant::FOOTER_TAGLINE,
            description: AppConstant::META_DESCRIPTION,
            url: route(RouteConstant::HOME),
            image: route(RouteConstant::SHARE_HOME),
        );
    }

    public function homeAbsolutePath(): string
    {
        $relative = ShareConstant::DIRECTORY.'/home.png';
        $disk = Storage::disk('public');

        if (! $disk->exists($relative)) {
            $disk->put($relative, $this->homePng());
        }

        return $disk->path($relative);
    }

    public function absolutePath(Event $event): string
    {
        $relative = ShareConstant::DIRECTORY.'/'.$event->slug.'-'.$this->signature($event).'.png';
        $disk = Storage::disk('public');

        if (! $disk->exists($relative)) {
            $this->forgetOlder(ShareConstant::DIRECTORY, $event->slug.'-', $relative);
            $disk->put($relative, $this->png($event));
        }

        return $disk->path($relative);
    }

    public function recapAbsolutePath(User $user, Event $event, EventRecapSnapshot $recap): string
    {
        $relative = RecapConstant::DIRECTORY.'/'.$event->slug.'-u'.$user->id.'-'.$this->recapSignature($user, $event, $recap).'.png';
        $disk = Storage::disk('public');

        if (! $disk->exists($relative)) {
            $this->forgetOlder(RecapConstant::DIRECTORY, $event->slug.'-u'.$user->id.'-', $relative);
            $disk->put($relative, $this->recapPng($recap));
        }

        return $disk->path($relative);
    }

    public function description(Event $event): string
    {
        $when = DisplayTime::format($event->start_at, 'M j, Y g:i A');
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags((string) $event->description)) ?? '');
        $summary = $plain !== ''
            ? $plain
            : $when.' · '.$event->venue;

        return Str::limit($summary, 160, '');
    }

    private function signature(Event $event): string
    {
        return substr(sha1(implode('|', [
            $event->title,
            (string) $event->venue,
            DisplayTime::format($event->start_at, 'M j, Y g:i A'),
            (string) $event->updated_at,
        ])), 0, 12);
    }

    private function recapSignature(User $user, Event $event, EventRecapSnapshot $recap): string
    {
        return substr(sha1(implode('|', [
            $user->id,
            $event->id,
            $recap->eventsAttended,
            $recap->hoursLabel,
            $recap->points,
            $recap->badges,
            (string) $user->updated_at,
        ])), 0, 12);
    }

    private function forgetOlder(string $directory, string $prefix, string $keep): void
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($directory)) {
            return;
        }

        foreach ($disk->files($directory) as $file) {
            if ($file !== $keep && str_starts_with(basename($file), $prefix)) {
                $disk->delete($file);
            }
        }
    }

    private function png(Event $event): string
    {
        [$image, $navy, $teal, $coral, $white, $mist, $bold, $regular] = $this->canvas();

        imagefilledrectangle($image, 0, 0, ShareConstant::WIDTH, ShareConstant::HEIGHT, $navy);
        imagefilledrectangle($image, 0, 0, 28, ShareConstant::HEIGHT, $coral);
        imagefilledrectangle($image, 860, 0, ShareConstant::WIDTH, ShareConstant::HEIGHT, $teal);

        imagettftext($image, 22, 0, 72, 110, $coral, $bold, ShareConstant::LABEL_BRAND);

        $lines = $this->wrap($event->title, 52, $bold, 760);
        $cursor = 210;

        foreach ($lines as $line) {
            imagettftext($image, 52, 0, 72, $cursor, $white, $bold, $line);
            $cursor += 68;
        }

        $when = DisplayTime::format($event->start_at, 'M j, Y · g:i A');
        imagettftext($image, 26, 0, 72, 520, $mist, $regular, $when);
        imagettftext($image, 26, 0, 72, 568, $mist, $regular, Str::limit((string) $event->venue, 42, ''));

        return $this->encode($image);
    }

    private function homePng(): string
    {
        [$image, $navy, $teal, $coral, $white, $mist, $bold, $regular] = $this->canvas();

        imagefilledrectangle($image, 0, 0, ShareConstant::WIDTH, ShareConstant::HEIGHT, $navy);
        imagefilledrectangle($image, 0, 0, 28, ShareConstant::HEIGHT, $coral);
        imagefilledrectangle($image, 860, 0, ShareConstant::WIDTH, ShareConstant::HEIGHT, $teal);

        imagettftext($image, 22, 0, 72, 110, $coral, $bold, ShareConstant::LABEL_BRAND);

        $lines = $this->wrap(AppConstant::FOOTER_TAGLINE, 56, $bold, 760);
        $cursor = 230;

        foreach ($lines as $line) {
            imagettftext($image, 56, 0, 72, $cursor, $white, $bold, $line);
            $cursor += 72;
        }

        $sub = $this->wrap(AppConstant::META_DESCRIPTION, 24, $regular, 700);
        $cursor += 30;

        foreach (array_slice($sub, 0, 3) as $line) {
            imagettftext($image, 24, 0, 72, $cursor, $mist, $regular, $line);
            $cursor += 36;
        }

        imagettftext($image, 20, 0, 72, ShareConstant::HEIGHT - 72, $coral, $bold, ShareConstant::LABEL_BRAND);

        return $this->encode($image);
    }

    private function recapPng(EventRecapSnapshot $recap): string
    {
        [$image, $navy, $teal, $coral, $white, $mist, $bold, $regular] = $this->canvas();

        imagefilledrectangle($image, 0, 0, ShareConstant::WIDTH, ShareConstant::HEIGHT, $navy);
        imagefilledrectangle($image, 0, 0, ShareConstant::WIDTH, 18, $coral);
        imagefilledrectangle($image, 0, 430, ShareConstant::WIDTH, ShareConstant::HEIGHT, $teal);

        imagettftext($image, 22, 0, 72, 90, $coral, $bold, ShareConstant::LABEL_RECAP_KICKER);
        imagettftext($image, 42, 0, 72, 160, $white, $bold, Str::limit($recap->name, 28, ''));
        imagettftext($image, 22, 0, 72, 210, $mist, $regular, Str::limit($recap->eventTitle, 48, ''));

        $stats = [
            [RecapConstant::LABEL_EVENTS, (string) $recap->eventsAttended],
            [RecapConstant::LABEL_HOURS, $recap->hoursLabel],
            [RecapConstant::LABEL_POINTS, (string) $recap->points],
            [RecapConstant::LABEL_BADGES, (string) $recap->badges],
        ];

        $x = 72;

        foreach ($stats as [$label, $value]) {
            imagettftext($image, 18, 0, $x, 500, $mist, $regular, $label);
            imagettftext($image, 40, 0, $x, 560, $white, $bold, $value);
            $x += 280;
        }

        imagettftext($image, 18, 0, 72, 600, $coral, $bold, ShareConstant::LABEL_BRAND);

        return $this->encode($image);
    }

    /**
     * @return array{0: \GdImage, 1: int, 2: int, 3: int, 4: int, 5: int, 6: string, 7: string}
     */
    private function canvas(): array
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagettftext')) {
            throw new RuntimeException('GD with FreeType is required to draw share images.');
        }

        $image = imagecreatetruecolor(ShareConstant::WIDTH, ShareConstant::HEIGHT);

        if ($image === false) {
            throw new RuntimeException('The share image could not be created.');
        }

        return [
            $image,
            imagecolorallocate($image, 7, 26, 40),
            imagecolorallocate($image, 11, 61, 74),
            imagecolorallocate($image, 209, 67, 50),
            imagecolorallocate($image, 248, 250, 252),
            imagecolorallocate($image, 240, 253, 250),
            $this->font(true),
            $this->font(false),
        ];
    }

    private function encode(\GdImage $image): string
    {
        ob_start();
        imagepng($image);
        imagedestroy($image);
        $binary = ob_get_clean();

        if (! is_string($binary) || $binary === '') {
            throw new RuntimeException('The share image could not be encoded.');
        }

        return $binary;
    }

    /**
     * @return list<string>
     */
    private function wrap(string $text, int $size, string $font, int $maxWidth): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            $box = imagettfbbox($size, 0, $font, $candidate);
            $width = is_array($box) ? abs($box[2] - $box[0]) : $maxWidth + 1;

            if ($width > $maxWidth && $current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return array_slice($lines, 0, 3);
    }

    private function font(bool $bold): string
    {
        $file = $bold ? 'DejaVuSans-Bold.ttf' : 'DejaVuSans.ttf';
        $path = base_path('vendor/dompdf/dompdf/lib/fonts/'.$file);

        if (! is_file($path)) {
            throw new RuntimeException('The share image font is missing.');
        }

        return $path;
    }
}
