<?php

namespace App\Notifications;

use App\Constants\AppConstant;
use App\Constants\ContactConstant;
use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactMessageReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ContactMessage $message,
    ) {
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $topicLabels = ContactConstant::topicLabels();
        $topicValue = $this->message->topic->value;
        $topicLabel = $topicLabels[$topicValue] ?? $topicValue;

        return (new MailMessage)
            ->subject(AppConstant::APP_NAME.' contact: '.$topicLabel)
            ->greeting('New contact message')
            ->line('From: '.$this->message->name.' <'.$this->message->email.'>')
            ->line('Topic: '.$topicLabel)
            ->line($this->message->message);
    }

    /**
     * @return array{contact_message_id: int, topic: string, message: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'contact_message_id' => (int) $this->message->id,
            'topic' => $this->message->topic->value,
            'message' => 'A new contact form message was received.',
        ];
    }
}
