<?php

namespace App\Notifications\Support;

use Illuminate\Notifications\Messages\MailMessage;

final class EventNotice
{
    /**
     * @param  list<string>  $lines
     */
    public static function message(
        string $subject,
        string $kicker,
        string $greeting,
        array $lines,
        string $eventTitle,
        string $eventWhen,
        string $eventVenue,
        string $actionText,
        string $actionUrl,
    ): MailMessage {
        return (new MailMessage)
            ->subject($subject)
            ->markdown('mail.event-notice', [
                'kicker' => $kicker,
                'greeting' => $greeting,
                'lines' => $lines,
                'eventTitle' => $eventTitle,
                'eventWhen' => $eventWhen,
                'eventVenue' => $eventVenue,
                'actionText' => $actionText,
                'actionUrl' => $actionUrl,
            ]);
    }
}
