<?php

namespace App\Livewire\Dashboard;

use App\Constants\OnboardingConstant;
use App\Constants\RouteConstant;
use App\Constants\ScheduleConflictConstant;
use App\Constants\TeamConstant;
use App\Enums\RegistrationStatus;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventTeam;
use App\Models\EventTeamMember;
use App\Models\User;
use App\Models\UserBadge;
use App\Services\CertificateService;
use App\Services\EventDayService;
use App\Services\EventLocationService;
use App\Services\EventScheduleService;
use App\Services\GamificationService;
use App\Services\OnboardingService;
use App\Services\ProfileChecklistService;
use App\Services\QrCodeService;
use App\Services\QuestService;
use App\Services\RecommendationService;
use App\Services\RegistrationService;
use App\Services\ScheduleConflictService;
use App\Services\SocietyFollowService;
use App\Services\TeamService;
use App\Types\EventLocationLinks;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Layout('layouts.eventsphere')]
#[Lazy]
class ParticipantDashboard extends Component
{
    public User $user;

    public string $teamNotice = '';

    public string $teamNoticeType = '';

    public function mount(): void
    {
        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        $this->user = $user;

        if (app(OnboardingService::class)->needsOnboarding($user)) {
            $this->redirect(route(RouteConstant::ONBOARDING), navigate: true);

            return;
        }

        $this->expireOffers();
    }

    public function dismissBadge(int $badgeId): void
    {
        UserBadge::query()
            ->whereKey($badgeId)
            ->where('user_id', $this->user->id)
            ->whereNull('celebrated_at')
            ->update(['celebrated_at' => Carbon::now('UTC')]);
    }

    public function claim(int $registrationId, RegistrationService $registrationService): void
    {
        $registration = EventRegistration::query()
            ->whereKey($registrationId)
            ->where('user_id', $this->user->id)
            ->with('event')
            ->first();

        if ($registration?->event === null) {
            return;
        }

        try {
            $registrationService->claimOffer($this->user, $registration->event);
        } catch (InvalidArgumentException) {
            $this->expireOffers();
        }
    }

    public function placeholder(array $params = []): View
    {
        return view('livewire.placeholders.participant-dashboard', $params);
    }

    public function removeTeamMember(int $teamId, int $userId, TeamService $teams): void
    {
        $actor = auth()->user();
        $team = EventTeam::query()->find($teamId);
        $member = User::query()->find($userId);

        if ($actor === null || $team === null || $member === null) {
            return;
        }

        try {
            $teams->removeMember($actor, $team, $member);
            $this->teamNotice = TeamConstant::MESSAGE_REMOVED;
            $this->teamNoticeType = 'success';
        } catch (InvalidArgumentException $exception) {
            $this->teamNotice = $exception->getMessage();
            $this->teamNoticeType = 'error';
        }
    }

    public function render(
        RecommendationService $recommendationService,
        EventLocationService $eventLocationService,
        ScheduleConflictService $scheduleConflictService,
        GamificationService $gamificationService,
        SocietyFollowService $societyFollowService,
        TeamService $teams,
        QrCodeService $qrCodeService,
        EventDayService $eventDayService,
        QuestService $questService,
        EventScheduleService $schedule,
        ProfileChecklistService $profileChecklist,
        CertificateService $certificateService,
    ): View {
        /** @var Collection<int, EventRegistration> $registrations */
        $registrations = EventRegistration::query()
            ->with(['event.category', 'event.media', 'attendance', 'certificate'])
            ->where('user_id', $this->user->id)
            ->where('status', '!=', RegistrationStatus::Cancelled)
            ->orderByDesc('registered_at')
            ->get();

        $eventDayRegistration = $eventDayService->focusRegistration(
            $this->user,
            $registrations
                ->filter(fn (EventRegistration $registration): bool => $registration->status === RegistrationStatus::Registered)
                ->values(),
        );
        $eventDay = $eventDayRegistration === null
            ? null
            : $eventDayService->snapshot($this->user, $eventDayRegistration);

        $recommendations = Cache::remember(
            'dashboard:recommendations:'.$this->user->id.':'.$this->user->updated_at?->timestamp,
            120,
            fn () => $recommendationService->recommendFor($this->user),
        );
        $nextPass = $this->nextPass($registrations);

        /** @var Collection<int, UserBadge> $badges */
        $badges = UserBadge::query()
            ->where('user_id', $this->user->id)
            ->orderByDesc('awarded_at')
            ->get();

        $this->user->refresh();

        $conflictMessages = [];

        foreach ($scheduleConflictService->titlesByEventId($registrations) as $eventId => $titles) {
            $conflictMessages[$eventId] = ScheduleConflictConstant::message($titles);
        }

        $certificates = Certificate::query()
            ->whereHas('registration', fn ($query) => $query->where('user_id', $this->user->id))
            ->with(['registration.event.society'])
            ->orderByDesc('issued_at')
            ->limit(6)
            ->get();

        $urlCertificates = $certificates
            ->merge($registrations->pluck('certificate')->filter())
            ->unique('id')
            ->values();

        $linkedinUrls = $urlCertificates->mapWithKeys(
            fn (Certificate $certificate): array => [$certificate->id => $certificateService->linkedinUrl($certificate)],
        );

        return view('livewire.dashboard.participant-dashboard', [
            'registrations' => $registrations,
            'recommendations' => $recommendations,
            'badges' => $badges,
            'points' => (int) $this->user->points,
            'greeting' => OnboardingConstant::greeting($this->user->name),
            'level' => $gamificationService->levelFor($this->user),
            'streak' => $gamificationService->streakFor($this->user),
            'questBoard' => $questService->boardFor($this->user),
            'certificates' => $certificates,
            'linkedinUrls' => $linkedinUrls,
            'nextPass' => $nextPass,
            'heroCountdownSeconds' => $nextPass?->event === null ? 0 : $schedule->secondsUntilStart($nextPass->event),
            'heroCountdownStatus' => $nextPass?->event === null ? null : $schedule->status($nextPass->event),
            'heroCountdownLabel' => $nextPass?->event === null ? null : $schedule->label($nextPass->event),
            'eventDay' => $eventDay,
            'eventDayEvent' => $eventDayRegistration?->event,
            'freshBadge' => $badges->first(fn (UserBadge $badge): bool => $badge->celebrated_at === null),
            'locationLinksByEventId' => $this->locationLinksByEventId($registrations, $eventLocationService),
            'conflictMessages' => $conflictMessages,
            'followedEvents' => $societyFollowService->upcomingFor($this->user),
            'followsSocieties' => $this->user->followedSocieties()->exists(),
            'teamCards' => $this->teamCards($teams, $qrCodeService),
            'checklist' => $profileChecklist->for($this->user),
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function teamCards(TeamService $teams, QrCodeService $qrCodeService): Collection
    {
        return EventTeam::query()
            ->whereHas('members', fn ($query) => $query->where('user_id', $this->user->id))
            ->with(['event', 'members.user'])
            ->get()
            ->filter(function (EventTeam $team): bool {
                return $team->event?->end_at !== null && $team->event->end_at->greaterThanOrEqualTo(Carbon::now('UTC'));
            })
            ->sortBy(fn (EventTeam $team) => $team->event?->start_at?->getTimestamp() ?? 0)
            ->take(3)
            ->values()
            ->map(function (EventTeam $team) use ($teams, $qrCodeService): array {
                $isLeader = (int) $team->leader_id === (int) $this->user->id;
                $inviteOpen = $team->invite_expires_at === null || $team->invite_expires_at->greaterThan(Carbon::now('UTC'));
                $submitted = $team->registrations()
                    ->where('status', '!=', RegistrationStatus::Cancelled)
                    ->exists();
                $showInvite = $isLeader && $inviteOpen && ! $submitted;
                $inviteUrl = $showInvite ? $teams->inviteUrl($team) : null;

                return [
                    'id' => (int) $team->id,
                    'name' => $team->name,
                    'eventTitle' => (string) $team->event?->title,
                    'eventUrl' => $team->event === null ? null : route(RouteConstant::EVENTS_SHOW, $team->event),
                    'count' => $team->members->count(),
                    'max' => $team->event?->team_size_max,
                    'isLeader' => $isLeader,
                    'removalOpen' => $team->event !== null && $team->event->teamDeadline()->greaterThan(Carbon::now('UTC')),
                    'inviteUrl' => $inviteUrl,
                    'qr' => $inviteUrl === null ? null : $qrCodeService->generateSvg($inviteUrl),
                    'members' => $team->members->map(fn (EventTeamMember $member): array => [
                        'id' => (int) $member->user_id,
                        'name' => (string) ($member->user?->name ?? 'Member'),
                        'leader' => (int) $member->user_id === (int) $team->leader_id,
                    ])->values()->all(),
                ];
            });
    }

    /**
     * @param  Collection<int, EventRegistration>  $registrations
     */
    private function nextPass(Collection $registrations): ?EventRegistration
    {
        return $registrations
            ->filter(function (EventRegistration $registration): bool {
                if ($registration->status !== RegistrationStatus::Registered) {
                    return false;
                }

                $event = $registration->event;
                $ends = $event?->end_at ?? $event?->start_at;

                return $ends !== null && $ends->isFuture();
            })
            ->sortBy(fn (EventRegistration $registration): int => $registration->event?->start_at?->getTimestamp() ?? PHP_INT_MAX)
            ->first();
    }

    private function expireOffers(): void
    {
        $events = Event::query()
            ->whereIn('id', EventRegistration::query()
                ->where('user_id', $this->user->id)
                ->where('status', RegistrationStatus::Offered)
                ->select('event_id'))
            ->get();

        $registrationService = app(RegistrationService::class);

        foreach ($events as $event) {
            $registrationService->expireDueClaims($event);
        }
    }

    /**
     * @param  Collection<int, EventRegistration>  $registrations
     * @return array<int, EventLocationLinks>
     */
    private function locationLinksByEventId(
        Collection $registrations,
        EventLocationService $eventLocationService,
    ): array {
        $linksByEventId = [];

        foreach ($registrations as $registration) {
            $event = $registration->event;

            if ($event === null || array_key_exists($event->id, $linksByEventId)) {
                continue;
            }

            $links = $eventLocationService->linksForEvent($event);

            if ($links !== null) {
                $linksByEventId[$event->id] = $links;
            }
        }

        return $linksByEventId;
    }
}
