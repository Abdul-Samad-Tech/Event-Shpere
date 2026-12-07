<?php

namespace App\Jobs;

use App\Models\Event;
use App\Services\RegistrationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;

class PromoteFromWaitlistJob implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Event $event,
        public ?int $registrationId = null,
    ) {}

    public function handle(RegistrationService $registrationService): void
    {
        $registrationService->expireDueClaims($this->event);
    }
}
