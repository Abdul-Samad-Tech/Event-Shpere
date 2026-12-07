<?php

namespace App\Jobs;

use App\Models\EventRegistration;
use App\Services\CertificateService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateCertificateJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public EventRegistration $registration,
    ) {
    }

    public function handle(CertificateService $certificateService): void
    {
        $certificateService->issueForRegistration($this->registration);
    }
}
