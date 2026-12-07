<?php

namespace App\Livewire\Notifications;

use App\Constants\NotificationConstant;
use App\Constants\RouteConstant;
use App\Models\Event;
use App\Models\Society;
use App\Notifications\EventAnnouncementNotification;
use App\Notifications\SocietyEventApprovedNotification;
use App\Notifications\WaitlistOfferNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationCenter extends Component
{
    public bool $open = false;

    public function toggleOpen(): void
    {
        $this->open = ! $this->open;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function markAllRead(): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $user->unreadNotifications()->update(['read_at' => now()]);
    }

    public function openItem(string $id): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        /** @var DatabaseNotification|null $notification */
        $notification = $user->notifications()->find($id);

        if (! $notification instanceof DatabaseNotification) {
            return;
        }

        $notification->markAsRead();
        $this->open = false;

        $url = $this->urlFor($notification);

        if (is_string($url)) {
            $this->redirect($url);
        }
    }

    public function render(): View
    {
        $user = Auth::user();

        $items = [];
        $unread = 0;

        if ($user !== null) {
            $notifications = $user->notifications()->latest()->limit(15)->get();
            $unread = $user->unreadNotifications()->count();

            foreach ($notifications as $notification) {
                $items[] = $this->present($notification);
            }
        }

        return view('livewire.notifications.notification-center', [
            'items' => $items,
            'unread' => $unread,
        ]);
    }

    /**
     * @return array{id: string, kind: string, title: string, body: string, url: ?string, read: bool, at: ?string}
     */
    private function present(DatabaseNotification $notification): array
    {
        $data = $notification->data ?? [];
        $kind = $this->kindFor($notification);

        return [
            'id' => (string) $notification->id,
            'kind' => $kind,
            'title' => $this->titleFor($kind, $data),
            'body' => (string) ($data['body'] ?? $data['message'] ?? ''),
            'url' => $this->urlFor($notification),
            'read' => $notification->read_at !== null,
            'at' => $notification->created_at?->diffForHumans(),
        ];
    }

    private function kindFor(DatabaseNotification $notification): string
    {
        return match ($notification->type) {
            EventAnnouncementNotification::class => NotificationConstant::KIND_ANNOUNCEMENT,
            WaitlistOfferNotification::class => NotificationConstant::KIND_WAITLIST,
            SocietyEventApprovedNotification::class => NotificationConstant::KIND_SOCIETY,
            default => NotificationConstant::KIND_GENERIC,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function titleFor(string $kind, array $data): string
    {
        $eventTitle = (string) ($data['event_title'] ?? '');

        return match ($kind) {
            NotificationConstant::KIND_ANNOUNCEMENT => $eventTitle !== ''
                ? __(NotificationConstant::LABEL_NEW_ANNOUNCEMENT).': '.$eventTitle
                : __(NotificationConstant::LABEL_NEW_ANNOUNCEMENT),
            NotificationConstant::KIND_WAITLIST => $eventTitle !== ''
                ? __(NotificationConstant::LABEL_SEAT_OFFERED).': '.$eventTitle
                : __(NotificationConstant::LABEL_SEAT_OFFERED),
            NotificationConstant::KIND_SOCIETY => (string) ($data['message'] ?? __(NotificationConstant::LABEL_SOCIETY_APPROVED)),
            default => (string) ($data['message'] ?? __(NotificationConstant::LABEL_NOTIFICATION)),
        };
    }

    private function urlFor(DatabaseNotification $notification): ?string
    {
        $data = $notification->data ?? [];

        if (isset($data['society_id']) && $notification->type === SocietyEventApprovedNotification::class) {
            $society = Society::query()->find((int) $data['society_id']);

            if ($society !== null) {
                return route(RouteConstant::SOCIETIES_SHOW, $society);
            }
        }

        $eventId = isset($data['event_id']) ? (int) $data['event_id'] : 0;

        if ($eventId > 0) {
            $event = Event::query()->find($eventId);

            if ($event !== null) {
                return route(RouteConstant::EVENTS_SHOW, $event);
            }
        }

        return null;
    }
}
