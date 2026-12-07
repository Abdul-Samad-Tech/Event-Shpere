<?php

namespace App\Services;

use App\Constants\ContactConstant;
use App\Enums\ContactStatus;
use App\Exceptions\ContactSubmissionException;
use App\Models\ContactMessage;
use App\Notifications\ContactMessageReceivedNotification;
use App\Types\ContactSubmission;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

class ContactService
{
    public function submit(ContactSubmission $submission, string $ipAddress): ?ContactMessage
    {
        if ($this->isHoneypotFilled($submission->honeypot)) {
            return null;
        }

        $this->assertWithinRateLimit($ipAddress);

        $message = $this->persist($submission, $ipAddress);
        RateLimiter::hit($this->rateLimitKey($ipAddress), ContactConstant::RATE_LIMIT_DECAY_SECONDS);
        $this->notifyInbox($message);

        Log::info('contact.message.received', [
            'id' => $message->id,
            'topic' => $message->topic->value,
        ]);

        return $message;
    }

    public function markRead(ContactMessage $message): ContactMessage
    {
        if ($message->status !== ContactStatus::New) {
            return $message;
        }

        $message->status = ContactStatus::Read;
        $message->read_at = Carbon::now('UTC');
        $message->save();

        return $message;
    }

    public function markStatus(ContactMessage $message, ContactStatus $status): ContactMessage
    {
        $message->status = $status;

        if ($status === ContactStatus::Read && $message->read_at === null) {
            $message->read_at = Carbon::now('UTC');
        }

        $message->save();

        return $message;
    }

    private function isHoneypotFilled(string $honeypot): bool
    {
        return trim($honeypot) !== '';
    }

    private function assertWithinRateLimit(string $ipAddress): void
    {
        $key = $this->rateLimitKey($ipAddress);

        if (RateLimiter::tooManyAttempts($key, ContactConstant::RATE_LIMIT_MAX)) {
            throw new ContactSubmissionException(ContactConstant::ERROR_RATE_LIMIT);
        }
    }

    private function persist(ContactSubmission $submission, string $ipAddress): ContactMessage
    {
        return ContactMessage::query()->create([
            'user_id' => $submission->userId,
            'name' => $this->sanitizeLine($submission->name, ContactConstant::MAX_NAME),
            'email' => $this->sanitizeLine($submission->email, ContactConstant::MAX_EMAIL),
            'topic' => $submission->topic,
            'message' => $this->sanitizeMessage($submission->message),
            'status' => ContactStatus::New,
            'ip_hash' => $this->hashIp($ipAddress),
        ]);
    }

    private function notifyInbox(ContactMessage $message): void
    {
        $inbox = config('mail.from.address');

        if (! is_string($inbox) || $inbox === '') {
            return;
        }

        try {
            Notification::route('mail', $inbox)
                ->notify(new ContactMessageReceivedNotification($message));
        } catch (RuntimeException $exception) {
            report($exception);
        }
    }

    private function sanitizeLine(string $value, int $maxLength): string
    {
        $clean = trim(strip_tags($value));

        return mb_substr($clean, 0, $maxLength);
    }

    private function sanitizeMessage(string $value): string
    {
        $clean = trim(strip_tags($value));

        return mb_substr($clean, 0, ContactConstant::MAX_MESSAGE);
    }

    private function hashIp(string $ipAddress): string
    {
        $appKey = config('app.key');
        $secret = is_string($appKey) ? $appKey : '';

        return hash_hmac('sha256', $ipAddress, $secret);
    }

    private function rateLimitKey(string $ipAddress): string
    {
        return ContactConstant::RATE_LIMIT_KEY_PREFIX.$this->hashIp($ipAddress);
    }
}
