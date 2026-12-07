<?php

namespace App\Services;

use App\Constants\AppConstant;
use App\Models\Certificate;
use App\Models\EventRegistration;
use App\Notifications\CertificateIssuedNotification;
use App\Types\CertificateVerification;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class CertificateService
{
    public function issueForRegistration(EventRegistration $registration, bool $force = false): Certificate
    {
        $registration->loadMissing(['attendance', 'user', 'event', 'certificate']);

        if (! $force && ($registration->attendance === null || $registration->attendance->checked_in_at === null)) {
            throw new RuntimeException('Certificate can only be issued after attendance check-in.');
        }

        if ($registration->certificate !== null) {
            return $this->regeneratePdf($registration->certificate);
        }

        $verificationCode = Str::upper(Str::random(12));
        $issuedAt = Carbon::now('UTC');
        $relativePath = 'certificates/'.$verificationCode.'.pdf';

        $pdf = Pdf::loadView('pdf.certificate', [
            'appName' => AppConstant::APP_NAME,
            'participantName' => (string) $registration->user->name,
            'eventTitle' => (string) $registration->event->title,
            'issuedAt' => $issuedAt->toDateString(),
            'verificationCode' => $verificationCode,
            'venue' => (string) $registration->event->venue,
        ])->setPaper('a4', 'landscape');

        Storage::disk('public')->put($relativePath, $pdf->output());

        $certificate = Certificate::query()->create([
            'registration_id' => $registration->id,
            'file_path' => $relativePath,
            'issued_at' => $issuedAt,
            'verification_code' => $verificationCode,
        ]);

        $registration->user->notify(new CertificateIssuedNotification($certificate));

        return $certificate;
    }

    public function findByVerificationCode(string $code): ?Certificate
    {
        $normalized = $this->normalizeCode($code);

        if (strlen($normalized) < 6) {
            return null;
        }

        return Certificate::query()
            ->with(['registration.user', 'registration.event'])
            ->whereRaw('UPPER(verification_code) = ?', [$normalized])
            ->first();
    }

    public function findVerification(string $code): ?CertificateVerification
    {
        $certificate = $this->findByVerificationCode($code);

        if ($certificate === null || $certificate->registration === null) {
            return null;
        }

        $issuedAt = $certificate->issued_at;

        return new CertificateVerification(
            participantName: (string) ($certificate->registration->user?->name ?? 'Participant'),
            eventTitle: (string) ($certificate->registration->event?->title ?? 'Campus event'),
            venue: (string) ($certificate->registration->event?->venue ?? ''),
            issuedAtLabel: $issuedAt === null ? '' : $issuedAt->timezone('UTC')->format('F j, Y'),
            verificationCode: (string) $certificate->verification_code,
        );
    }

    private function normalizeCode(string $code): string
    {
        $stripped = preg_replace('/[^A-Za-z0-9]/', '', $code);

        return strtoupper($stripped ?? '');
    }

    public function regeneratePdf(Certificate $certificate): Certificate
    {
        $certificate->loadMissing(['registration.user', 'registration.event']);

        if ($certificate->registration === null) {
            throw new RuntimeException('Certificate registration is missing.');
        }

        $issuedAt = $certificate->issued_at ?? Carbon::now('UTC');
        $verificationCode = $certificate->verification_code ?: Str::upper(Str::random(12));
        $relativePath = 'certificates/'.$verificationCode.'.pdf';

        $pdf = Pdf::loadView('pdf.certificate', [
            'appName' => AppConstant::APP_NAME,
            'participantName' => (string) $certificate->registration->user->name,
            'eventTitle' => (string) $certificate->registration->event->title,
            'issuedAt' => $issuedAt->toDateString(),
            'verificationCode' => $verificationCode,
            'venue' => (string) $certificate->registration->event->venue,
        ])->setPaper('a4', 'landscape');

        if ($certificate->file_path !== null && Storage::disk('public')->exists($certificate->file_path)) {
            Storage::disk('public')->delete($certificate->file_path);
        }

        Storage::disk('public')->put($relativePath, $pdf->output());

        $certificate->update([
            'file_path' => $relativePath,
            'issued_at' => $issuedAt,
            'verification_code' => $verificationCode,
        ]);

        return $certificate->fresh(['registration.user', 'registration.event']) ?? $certificate;
    }
}
