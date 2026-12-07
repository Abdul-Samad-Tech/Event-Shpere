<?php

namespace Tests\Feature;

use App\Constants\TeamConstant;
use App\Enums\RegistrationStatus;
use App\Jobs\PromoteFromWaitlistJob;
use App\Livewire\Dashboard\ParticipantDashboard;
use App\Livewire\Registration\RegisterButton;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventTeam;
use App\Models\User;
use App\Services\RegistrationService;
use App\Services\TeamService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class TeamRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private RegistrationService $registrations;

    private TeamService $teams;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-07 08:00:00', 'UTC'));
        Notification::fake();
        Queue::fake([PromoteFromWaitlistJob::class]);
        $this->registrations = app(RegistrationService::class);
        $this->teams = app(TeamService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_a_team_is_waitlisted_together_when_capacity_is_short(): void
    {
        $event = $this->teamEvent(2, 1, 4);
        $team = $this->teamOf($event, 3);

        $rows = $this->registrations->registerTeam($team);

        $this->assertCount(3, $rows);
        $this->assertTrue($rows->every(fn (EventRegistration $row): bool => $row->status === RegistrationStatus::Waitlisted));
        $this->assertSame(0, EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Registered)
            ->count());
        $this->assertSame(3, EventRegistration::query()
            ->where('team_id', $team->id)
            ->where('status', RegistrationStatus::Waitlisted)
            ->count());
    }

    public function test_a_team_is_registered_together_when_capacity_covers_every_member(): void
    {
        $event = $this->teamEvent(3, 3, 3);
        $team = $this->teamOf($event, 3);

        $rows = $this->registrations->registerTeam($team);

        $this->assertCount(3, $rows);
        $this->assertTrue($rows->every(fn (EventRegistration $row): bool => $row->status === RegistrationStatus::Registered));
        $this->assertSame(0, $this->registrations->seatsRemaining($event->fresh()));
    }

    public function test_a_freed_seat_does_not_split_a_waitlisted_team(): void
    {
        $event = Event::factory()->approved()->create([
            'capacity' => 2,
            'start_at' => Carbon::parse('2026-12-01 10:00:00', 'UTC'),
            'end_at' => Carbon::parse('2026-12-01 18:00:00', 'UTC'),
        ]);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $heldFirst = $this->registrations->register($first, $event);
        $this->advanceMinutes(1);
        $heldSecond = $this->registrations->register($second, $event);

        $event->update([
            'team_size_min' => 2,
            'team_size_max' => 2,
        ]);
        $event->refresh();
        $team = $this->teamOf($event, 2);
        $this->registrations->registerTeam($team);

        $this->registrations->cancel($heldFirst);

        $this->assertSame(0, EventRegistration::query()
            ->where('team_id', $team->id)
            ->where('status', RegistrationStatus::Offered)
            ->count());
        $this->assertSame(2, EventRegistration::query()
            ->where('team_id', $team->id)
            ->where('status', RegistrationStatus::Waitlisted)
            ->count());

        $this->registrations->cancel($heldSecond);

        $offered = EventRegistration::query()->where('team_id', $team->id)->get();

        $this->assertCount(2, $offered);
        $this->assertTrue($offered->every(fn (EventRegistration $row): bool => $row->status === RegistrationStatus::Offered));
        $this->assertNotNull($offered[0]->claim_expires_at);
        $this->assertTrue($offered[0]->claim_expires_at->equalTo($offered[1]->claim_expires_at));
    }

    public function test_an_expired_team_invite_cannot_be_joined(): void
    {
        $event = $this->teamEvent(4, 1, 4);
        $team = $this->teamOf($event, 2);

        $team->forceFill([
            'invite_expires_at' => Carbon::now('UTC')->subMinute(),
        ])->save();

        try {
            $this->teams->join(User::factory()->create(), $team->invite_token);
            $this->fail('An expired invite should be refused.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(TeamConstant::MESSAGE_EXPIRED, $exception->getMessage());
        }

        $this->assertSame(2, $team->members()->count());
    }

    public function test_the_register_card_starts_a_team_and_the_dashboard_shows_it(): void
    {
        $event = $this->teamEvent(8, 1, 4);
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(RegisterButton::class, ['event' => $event])
            ->assertSee(TeamConstant::LABEL_FORM_HELP)
            ->set('teamName', 'Quiz Club')
            ->call('createTeam')
            ->assertSee('Quiz Club')
            ->assertSee(TeamConstant::LABEL_INVITE);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(ParticipantDashboard::class)
            ->assertSee(TeamConstant::LABEL_YOUR_TEAM)
            ->assertSee('Quiz Club');
    }

    private function teamEvent(int $capacity, int $min, int $max): Event
    {
        return Event::factory()->approved()->create([
            'capacity' => $capacity,
            'team_size_min' => $min,
            'team_size_max' => $max,
            'start_at' => Carbon::parse('2026-12-01 10:00:00', 'UTC'),
            'end_at' => Carbon::parse('2026-12-01 18:00:00', 'UTC'),
        ]);
    }

    private function teamOf(Event $event, int $size): EventTeam
    {
        $team = $this->teams->create(User::factory()->create(), $event, 'Night Circuit '.$event->id);

        for ($index = 1; $index < $size; $index++) {
            $this->teams->join(User::factory()->create(), $team->invite_token);
        }

        return $team->fresh() ?? $team;
    }

    private function advanceMinutes(int $minutes): void
    {
        Carbon::setTestNow(Carbon::now('UTC')->addMinutes($minutes));
    }
}
