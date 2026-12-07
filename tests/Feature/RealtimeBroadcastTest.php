<?php

namespace Tests\Feature;

use App\Broadcasting\EventAnnouncementChannel;
use App\Broadcasting\EventCheckInChannel;
use App\Constants\BroadcastConstant;
use App\Events\AttendeeCheckedIn;
use App\Events\CheckedInCountUpdated;
use App\Events\EventAnnouncementPosted;
use App\Events\SeatCountUpdated;
use App\Livewire\Events\EventAnnouncementForm;
use App\Models\Event;
use App\Models\User;
use App\Notifications\EventAnnouncementNotification;
use App\Services\EventAnnouncementService;
use App\Services\QrCodeService;
use App\Services\RegistrationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event as EventFacade;
use Livewire\Livewire;
use Tests\Support\RecordingBroadcaster;
use Tests\TestCase;

class RealtimeBroadcastTest extends TestCase
{
    use RefreshDatabase;

    private RecordingBroadcaster $broadcaster;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->broadcaster = $this->fakeBroadcasts();
    }

    public function test_registration_dispatches_a_public_seat_count_event(): void
    {
        EventFacade::fake([SeatCountUpdated::class]);

        $event = Event::factory()->approved()->create(['capacity' => 10]);
        $participant = User::factory()->participant()->create();

        app(RegistrationService::class)->register($participant, $event);

        EventFacade::assertDispatched(SeatCountUpdated::class, function (SeatCountUpdated $broadcast) use ($event): bool {
            return $broadcast->eventId === (int) $event->id
                && $broadcast->registeredCount === 1
                && $broadcast->seatsRemaining === 9
                && $broadcast->broadcastOn()[0]->name === BroadcastConstant::eventChannel((int) $event->id);
        });
    }

    public function test_check_in_is_broadcast_without_leaving_the_process(): void
    {
        $event = Event::factory()->approved()->create();
        $organizer = User::factory()->organizer()->create();
        $event->organizer()->associate($organizer);
        $event->save();

        $participant = User::factory()->participant()->create();
        $registration = app(RegistrationService::class)->register($participant, $event);
        $this->broadcaster->broadcasts = [];

        $qr = app(QrCodeService::class);
        $qr->verifyAndCheckIn($qr->rotatingPayload($registration->fresh(['attendance'])), $organizer, $event);

        $names = array_column($this->broadcaster->broadcasts, 'event');

        $this->assertContains(AttendeeCheckedIn::class, $names);
        $this->assertContains(CheckedInCountUpdated::class, $names);

        $checkIn = $this->broadcastNamed(AttendeeCheckedIn::class);
        $this->assertSame(
            [BroadcastConstant::checkInChannel((int) $event->id)],
            array_map(fn (string $channel): string => str_replace('private-', '', $channel), $checkIn['channels']),
        );
        $this->assertSame($participant->name, $checkIn['payload']['attendee_name']);

        $count = $this->broadcastNamed(CheckedInCountUpdated::class);
        $this->assertSame([BroadcastConstant::eventChannel((int) $event->id)], $count['channels']);
        $this->assertSame(1, $count['payload']['checked_in_count']);
    }

    public function test_announcement_is_saved_and_broadcast_only_to_registered_attendees(): void
    {
        EventFacade::fake([EventAnnouncementPosted::class]);

        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create(['organizer_id' => $organizer->id]);
        $event->capacity = 1;
        $event->save();

        $attendee = User::factory()->participant()->create();
        $waiting = User::factory()->participant()->create();

        app(RegistrationService::class)->register($attendee, $event);
        app(RegistrationService::class)->register($waiting, $event);

        app(EventAnnouncementService::class)->post($event, $organizer, 'Doors moved to Hall B.');

        $this->assertDatabaseHas('event_announcements', [
            'event_id' => $event->id,
            'user_id' => $organizer->id,
            'body' => 'Doors moved to Hall B.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $attendee->id,
            'notifiable_type' => User::class,
            'type' => EventAnnouncementNotification::class,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $waiting->id,
            'type' => EventAnnouncementNotification::class,
        ]);

        EventFacade::assertDispatched(EventAnnouncementPosted::class, function (EventAnnouncementPosted $broadcast) use ($attendee, $waiting): bool {
            return $broadcast->recipientIds === [(int) $attendee->id]
                && ! in_array((int) $waiting->id, $broadcast->recipientIds, true)
                && $broadcast->broadcastOn()[0]->name === 'private-'.BroadcastConstant::userChannel((int) $attendee->id);
        });
    }

    public function test_posting_an_update_reaches_the_broadcast_driver(): void
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create(['organizer_id' => $organizer->id]);
        $attendee = User::factory()->participant()->create();
        app(RegistrationService::class)->register($attendee, $event);
        $this->broadcaster->broadcasts = [];

        $this->actingAs($organizer);

        Livewire::test(EventAnnouncementForm::class, ['event' => $event])
            ->set('body', 'Bring a laptop.')
            ->call('post')
            ->assertHasNoErrors()
            ->assertSee('Bring a laptop.');

        $broadcast = $this->broadcastNamed(EventAnnouncementPosted::class);

        $this->assertSame(
            ['private-'.BroadcastConstant::userChannel((int) $attendee->id)],
            $broadcast['channels'],
        );
        $this->assertSame('Bring a laptop.', $broadcast['payload']['body']);
        $this->assertNotEmpty($attendee->fresh()->notifications);
    }

    public function test_a_participant_cannot_post_an_announcement(): void
    {
        $event = Event::factory()->approved()->create();
        $participant = User::factory()->participant()->create();

        $this->actingAs($participant);

        Livewire::test(EventAnnouncementForm::class, ['event' => $event])
            ->set('body', 'Not allowed')
            ->call('post')
            ->assertForbidden();
    }

    public function test_private_channels_only_admit_the_right_people(): void
    {
        $organizer = User::factory()->organizer()->create();
        $admin = User::factory()->admin()->create();
        $attendee = User::factory()->participant()->create();
        $stranger = User::factory()->participant()->create();
        $event = Event::factory()->approved()->create(['organizer_id' => $organizer->id]);
        app(RegistrationService::class)->register($attendee, $event);

        $announcements = app(EventAnnouncementChannel::class);
        $checkIn = app(EventCheckInChannel::class);

        $this->assertTrue($announcements->join($attendee, (int) $event->id));
        $this->assertTrue($announcements->join($organizer, (int) $event->id));
        $this->assertFalse($announcements->join($stranger, (int) $event->id));

        $this->assertTrue($checkIn->join($organizer, (int) $event->id));
        $this->assertTrue($checkIn->join($admin, (int) $event->id));
        $this->assertFalse($checkIn->join($attendee, (int) $event->id));
    }

    private function fakeBroadcasts(): RecordingBroadcaster
    {
        $recorder = new RecordingBroadcaster;

        config([
            'broadcasting.default' => 'recording',
            'broadcasting.connections.recording' => [
                'driver' => 'recording',
            ],
        ]);

        Broadcast::extend('recording', fn (): RecordingBroadcaster => $recorder);
        Broadcast::forgetDrivers();

        return $recorder;
    }

    /**
     * @return array{channels: list<string>, event: string, payload: array<string, mixed>}
     */
    private function broadcastNamed(string $event): array
    {
        foreach ($this->broadcaster->broadcasts as $broadcast) {
            if ($broadcast['event'] === $event) {
                return $broadcast;
            }
        }

        $this->fail('Broadcast ['.$event.'] was not sent.');
    }
}
