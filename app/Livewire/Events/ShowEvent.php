<?php

namespace App\Livewire\Events;

use App\Constants\AppConstant;
use App\Constants\EventLocationConstant;
use App\Constants\MailtoConstant;
use App\Constants\RoleConstant;
use App\Constants\RouteConstant;
use App\Constants\ShowEventConstant;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\AttendeeRosterService;
use App\Services\EventBrowseService;
use App\Services\EventLocationService;
use App\Services\MailtoService;
use App\Services\RecommendationService;
use App\Services\ShareImageService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.eventsphere')]
class ShowEvent extends Component
{
    public Event $event;

    public function mount(Event $event): void
    {
        $user = auth()->user();
        $isOwner = $user !== null && (int) $event->organizer_id === (int) $user->id;
        $isAdmin = $user !== null && $user->hasRole(RoleConstant::ROLE_ADMIN);

        if ($event->status !== EventStatus::Approved && ! $isOwner && ! $isAdmin) {
            abort(404);
        }

        $this->event = $event->load(['category', 'organizer', 'society', 'media']);
    }

    public function calendarUrl(EventLocationService $eventLocationService): string
    {
        $start = $this->event->start_at->utc()->format('Ymd\THis\Z');
        $end = $this->event->end_at->utc()->format('Ymd\THis\Z');
        $title = rawurlencode($this->event->title);
        $details = rawurlencode((string) $this->event->description);
        $location = rawurlencode($eventLocationService->calendarAddress($this->event));

        return ShowEventConstant::CALENDAR_GOOGLE."?action=TEMPLATE&text={$title}&dates={$start}/{$end}&details={$details}&location={$location}";
    }

    public function shareUrl(): string
    {
        return route(RouteConstant::EVENTS_SHOW, $this->event);
    }

    public function render(
        MailtoService $mailtoService,
        EventLocationService $eventLocationService,
        ShareImageService $shareImageService,
        RecommendationService $recommendations,
        AttendeeRosterService $roster,
        EventBrowseService $browse,
    ): View {
        $shareSubject = $this->shareMailSubject();
        $shareBody = $this->shareMailBody($eventLocationService);
        $organizerEmail = $this->event->organizer?->email;
        $organizerSubject = $this->organizerMailSubject();
        $organizerBody = $this->organizerMailBody();
        $locationLinks = $eventLocationService->linksForEvent($this->event);

        $shareUrl = $this->shareUrl();

        return view('livewire.events.show-event', [
            'calendarUrl' => $this->calendarUrl($eventLocationService),
            'calendarIcsUrl' => route(RouteConstant::CALENDAR_DOWNLOAD, $this->event),
            'calendarAppleUrl' => route(RouteConstant::CALENDAR_DOWNLOAD, [
                'event' => $this->event,
                ShowEventConstant::CALENDAR_INLINE => 1,
            ]),
            'shareUrl' => $shareUrl,
            'shareTitle' => $this->event->title,
            'shareText' => $shareBody,
            'shareXUrl' => ShowEventConstant::SHARE_X.'?url='.rawurlencode($shareUrl).'&text='.rawurlencode($this->event->title),
            'shareFacebookUrl' => ShowEventConstant::SHARE_FACEBOOK.'?u='.rawurlencode($shareUrl),
            'shareGmailUrl' => $mailtoService->gmailUrl(null, $shareSubject, $shareBody),
            'shareMailtoUrl' => $mailtoService->mailtoUrl(null, $shareSubject, $shareBody),
            'organizerGmailUrl' => filled($organizerEmail)
                ? $mailtoService->gmailUrl($organizerEmail, $organizerSubject, $organizerBody)
                : null,
            'organizerMailtoUrl' => filled($organizerEmail)
                ? $mailtoService->mailtoUrl($organizerEmail, $organizerSubject, $organizerBody)
                : null,
            'locationLinks' => $locationLinks,
            'fitReason' => $recommendations->fitReason(auth()->user(), $this->event),
            'going' => $roster->going($this->event),
            'relatedEvents' => $browse->related($this->event),
        ])->title($this->event->title.' · '.AppConstant::APP_NAME)
            ->layoutData([
                'shareMeta' => $shareImageService->meta($this->event),
            ]);
    }

    private function shareMailSubject(): string
    {
        return MailtoConstant::SUBJECT_SHARE_PREFIX.$this->event->title;
    }

    private function shareMailBody(EventLocationService $eventLocationService): string
    {
        return $this->event->title."\n\n"
            .EventLocationConstant::LABEL_VENUE.': '.$this->event->venue."\n"
            .EventLocationConstant::LABEL_LOCATION.': '.$eventLocationService->calendarAddress($this->event)."\n"
            .$this->event->start_at->utc()->format('M j, Y g:i A')." UTC\n\n"
            .$this->shareUrl();
    }

    private function organizerMailSubject(): string
    {
        return MailtoConstant::SUBJECT_ORGANIZER_PREFIX.$this->event->title;
    }

    private function organizerMailBody(): string
    {
        $organizerName = $this->event->organizer?->name ?? '';

        return 'Hello '.$organizerName.','."\n\n"
            .'I have a question about "'.$this->event->title.'".'."\n\n"
            .$this->shareUrl();
    }
}
