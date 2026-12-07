<?php

namespace App\Jobs;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Notifications\EventReminderNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendEventReminderJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Event $event,
        public bool $onlyUnopenedPass = false,
    ) {
    }

    public function handle(): void
    {
        EventRegistration::query()
            ->where('event_id', $this->event->id)
            ->where('status', RegistrationStatus::Registered)
            ->when($this->onlyUnopenedPass, function ($query): void {
                $query->whereNull('pass_opened_at')
                    ->whereDoesntHave('attendance', function ($attendance): void {
                        $attendance->whereNotNull('checked_in_at');
                    });
            })
            ->with('user')
            ->each(function (EventRegistration $registration): void {
                if ($registration->user === null) {
                    return;
                }

                $registration->user->notify(new EventReminderNotification(
                    $this->event,
                    $this->onlyUnopenedPass,
                ));
            });
    }
}
