<?php

namespace Tests\Feature;

use App\Constants\NotificationConstant;
use App\Constants\RouteConstant;
use App\Enums\RegistrationStatus;
use App\Livewire\Events\BrowseEvents;
use App\Livewire\Notifications\NotificationCenter;
use App\Livewire\Registration\RegisterButton;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class UiComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_center_lists_notifications_and_marks_all_read(): void
    {
        $user = User::factory()->create();
        $this->createNotification($user, read: false);
        $this->createNotification($user, read: false);
        $this->createNotification($user, read: true);

        $component = Livewire::actingAs($user)->test(NotificationCenter::class);
        $component->call('toggleOpen')->assertSet('open', true);
        $component->assertSee(__(NotificationConstant::LABEL_BELL));

        $component->call('markAllRead');

        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(3, $user->notifications()->count());
    }

    public function test_notification_center_open_item_marks_read_and_redirects_to_event(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->approved()->create();
        $notification = $this->createNotification($user, data: ['event_id' => $event->id, 'event_title' => $event->title]);

        Livewire::actingAs($user)
            ->test(NotificationCenter::class)
            ->call('openItem', (string) $notification->id)
            ->assertRedirect(route(RouteConstant::EVENTS_SHOW, $event));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_bookmark_toggle_dispatches_removed_event_for_undo(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->approved()->create();

        $component = Livewire::actingAs($user)->test(BrowseEvents::class);

        $component->call('toggleBookmark', $event->id);
        $this->assertTrue($user->bookmarkedEvents()->whereKey($event->id)->exists());

        $component->call('toggleBookmark', $event->id)
            ->assertDispatched('es-bookmark-removed', eventId: $event->id, title: $event->title);

        $this->assertFalse($user->bookmarkedEvents()->whereKey($event->id)->exists());

        // Undo path: toggling again restores the bookmark.
        $component->call('toggleBookmark', $event->id);
        $this->assertTrue($user->bookmarkedEvents()->whereKey($event->id)->exists());
    }

    public function test_registration_cancel_dispatches_undo_and_undo_restores_seat(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->approved()->create([
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(2),
        ]);

        $registration = app(RegistrationService::class)->register($user, $event);
        $this->assertSame(RegistrationStatus::Registered, $registration->status);

        $component = Livewire::actingAs($user)
            ->test(RegisterButton::class, ['event' => $event])
            ->call('cancel')
            ->assertDispatched('es-registration-cancelled', canUndo: true);

        $this->assertSame(RegistrationStatus::Cancelled, $registration->fresh()->status);

        $component->call('undoCancel');

        $this->assertSame(RegistrationStatus::Registered, $registration->fresh()->status);
        $this->assertNull($component->get('undoRegistrationId'));
    }

    public function test_undo_cancel_is_a_no_op_for_team_registrations(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->approved()->create([
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(2),
        ]);

        $registration = EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'team_id' => null,
            'status' => RegistrationStatus::Cancelled,
        ]);

        // Simulate a stale undo target that is no longer cancelled.
        $registration->update(['status' => RegistrationStatus::Registered]);

        Livewire::actingAs($user)
            ->test(RegisterButton::class, ['event' => $event])
            ->set('undoRegistrationId', $registration->id)
            ->call('undoCancel');

        $this->assertSame(RegistrationStatus::Registered, $registration->fresh()->status);
    }

    private function createNotification(User $user, bool $read = false, array $data = []): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\TestNotification',
            'data' => $data,
            'read_at' => $read ? now() : null,
        ]);
    }
}
