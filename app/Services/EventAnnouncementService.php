<?php

namespace App\Services;

use App\Constants\AnnouncementConstant;
use App\Constants\RoleConstant;
use App\Enums\RegistrationStatus;
use App\Events\EventAnnouncementPosted;
use App\Models\Event;
use App\Models\EventAnnouncement;
use App\Models\User;
use App\Notifications\EventAnnouncementNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;

class EventAnnouncementService
{
    public function canPost(User $user, Event $event): bool
    {
        if ($user->hasRole(RoleConstant::ROLE_ADMIN)) {
            return true;
        }

        return (int) $event->organizer_id === (int) $user->id;
    }

    public function canHear(User $user, int $eventId): bool
    {
        $event = Event::query()->find($eventId);

        if ($event === null) {
            return false;
        }

        if ($this->canPost($user, $event)) {
            return true;
        }

        return $event->registrations()
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Registered)
            ->exists();
    }

    public function post(Event $event, User $author, string $body): EventAnnouncement
    {
        $announcement = EventAnnouncement::query()->create([
            'event_id' => $event->id,
            'user_id' => $author->id,
            'body' => trim($body),
        ]);

        $recipients = $this->recipients($event);

        if ($recipients->isEmpty()) {
            return $announcement;
        }

        Notification::send($recipients, new EventAnnouncementNotification($announcement));

        event(new EventAnnouncementPosted(
            $announcement,
            $recipients->pluck('id')->map(fn (mixed $id): int => (int) $id)->all(),
        ));

        return $announcement;
    }

    /**
     * @return Collection<int, EventAnnouncement>
     */
    public function recent(Event $event): Collection
    {
        return EventAnnouncement::query()
            ->with('author')
            ->where('event_id', $event->id)
            ->latest()
            ->limit(AnnouncementConstant::RECENT_LIMIT)
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function recipients(Event $event): Collection
    {
        return User::query()
            ->whereIn('id', $event->registrations()
                ->where('status', RegistrationStatus::Registered)
                ->select('user_id'))
            ->get();
    }
}
