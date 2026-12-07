<?php

namespace App\Livewire\Certificates;

use App\Constants\AppConstant;
use App\Services\CertificateService;
use App\Types\CertificateVerification;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.eventsphere')]
class VerifyCertificate extends Component
{
    public string $code = '';

    public bool $searched = false;

    public bool $isValid = false;

    public string $statusMessage = '';

    public string $participantName = '';

    public string $eventTitle = '';

    public string $venue = '';

    public string $issuedAtLabel = '';

    public string $verifiedCode = '';

    private CertificateService $certificateService;

    public function boot(CertificateService $certificateService): void
    {
        $this->certificateService = $certificateService;
    }

    public function mount(?string $code = null): void
    {
        if ($code !== null && $code !== '') {
            $this->code = strtoupper(trim($code));
            $this->runVerification();
        }
    }

    public function verify(): void
    {
        $this->runVerification();
    }

    public function render(): View
    {
        return view('livewire.certificates.verify-certificate', [
            'appName' => AppConstant::APP_NAME,
        ]);
    }

    private function runVerification(): void
    {
        $this->validate([
            'code' => ['required', 'string', 'min:6', 'max:32'],
        ]);

        $this->code = strtoupper(trim($this->code));
        $verification = $this->certificateService->findVerification($this->code);
        $this->applyVerification($verification);
    }

    private function applyVerification(?CertificateVerification $verification): void
    {
        $this->searched = true;

        if ($verification === null) {
            $this->isValid = false;
            $this->statusMessage = 'No certificate found for that verification code.';
            $this->participantName = '';
            $this->eventTitle = '';
            $this->venue = '';
            $this->issuedAtLabel = '';
            $this->verifiedCode = '';

            return;
        }

        $this->isValid = true;
        $this->statusMessage = '';
        $this->participantName = $verification->participantName;
        $this->eventTitle = $verification->eventTitle;
        $this->venue = $verification->venue;
        $this->issuedAtLabel = $verification->issuedAtLabel;
        $this->verifiedCode = $verification->verificationCode;
        $this->code = $verification->verificationCode;
    }
}
