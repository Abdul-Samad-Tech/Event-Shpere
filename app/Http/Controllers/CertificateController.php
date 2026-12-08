<?php

namespace App\Http\Controllers;

use App\Constants\AppConstant;
use App\Constants\RoleConstant;
use App\Models\Certificate;
use App\Services\CertificateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificateController extends Controller
{
    public function download(Certificate $certificate, CertificateService $certificateService): StreamedResponse|Response
    {
        $this->authorizeCertificateAccess($certificate);

        $certificate->loadMissing(['registration.user', 'registration.event']);

        if ($certificate->file_path === null || ! Storage::disk('public')->exists($certificate->file_path)) {
            $certificate = $certificateService->regeneratePdf($certificate);
        }

        $filename = 'EventSphere-Certificate-'.$certificate->verification_code.'.pdf';

        return Storage::disk('public')->download($certificate->file_path, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function printView(Certificate $certificate, CertificateService $certificateService): View
    {
        $this->authorizeCertificateAccess($certificate);

        $certificate->loadMissing(['registration.user', 'registration.event']);

        if ($certificate->file_path === null || ! Storage::disk('public')->exists($certificate->file_path)) {
            $certificateService->regeneratePdf($certificate);
            $certificate->refresh();
        }

        return view('certificates.print', [
            'appName' => AppConstant::APP_NAME,
            'certificate' => $certificate,
            'participantName' => (string) $certificate->registration?->user?->name,
            'eventTitle' => (string) $certificate->registration?->event?->title,
            'issuedAt' => $certificate->issued_at?->timezone('UTC')->format('F j, Y') ?? '',
            'verificationCode' => $certificate->verification_code,
            'venue' => (string) $certificate->registration?->event?->venue,
            'linkedinUrl' => $certificateService->linkedinUrl($certificate),
        ]);
    }

    public function previewPdf(Certificate $certificate, CertificateService $certificateService): Response
    {
        $this->authorizeCertificateAccess($certificate);

        $certificate->loadMissing(['registration.user', 'registration.event']);

        $pdf = Pdf::loadView('pdf.certificate', [
            'appName' => AppConstant::APP_NAME,
            'participantName' => (string) $certificate->registration?->user?->name,
            'eventTitle' => (string) $certificate->registration?->event?->title,
            'issuedAt' => $certificate->issued_at?->toDateString() ?? '',
            'verificationCode' => $certificate->verification_code,
            'venue' => (string) $certificate->registration?->event?->venue,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('EventSphere-Certificate-'.$certificate->verification_code.'.pdf');
    }

    private function authorizeCertificateAccess(Certificate $certificate): void
    {
        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        if ($user->hasRole(RoleConstant::ROLE_ADMIN)) {
            return;
        }

        $certificate->loadMissing('registration');

        if ((int) $certificate->registration?->user_id === (int) $user->id) {
            return;
        }

        abort(403);
    }
}
