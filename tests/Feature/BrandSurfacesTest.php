<?php

namespace Tests\Feature;

use App\Constants\AppConstant;
use App\Constants\MailNoticeConstant;
use App\Constants\PwaConstant;
use App\Constants\RouteConstant;
use App\Constants\ShareConstant;
use App\Constants\StatusPageConstant;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Notifications\EventReminderNotification;
use App\Notifications\RegistrationConfirmedNotification;
use App\Notifications\WaitlistOfferNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandSurfacesTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_approved_event_publishes_a_share_image_and_meta_tags(): void
    {
        $event = Event::factory()->approved()->create([
            'title' => 'Harbor Night Market',
            'venue' => 'Studio Hall',
            'description' => 'A campus evening of stalls and music.',
        ]);

        $image = $this->get(route(RouteConstant::EVENTS_SHARE_IMAGE, $event));

        $image->assertOk();
        $image->assertHeader('Content-Type', ShareConstant::IMAGE_TYPE);
        $size = getimagesizefromstring($image->streamedContent());
        $this->assertIsArray($size);
        $this->assertSame(ShareConstant::WIDTH, $size[0]);
        $this->assertSame(ShareConstant::HEIGHT, $size[1]);

        $this->get(route(RouteConstant::EVENTS_SHOW, $event))
            ->assertOk()
            ->assertSee('property="og:title"', false)
            ->assertSee('Harbor Night Market', false)
            ->assertSee(route(RouteConstant::EVENTS_SHARE_IMAGE, $event), false);
    }

    public function test_a_draft_event_does_not_publish_a_share_image(): void
    {
        $event = Event::factory()->pending()->create();

        $this->get(route(RouteConstant::EVENTS_SHARE_IMAGE, $event))->assertNotFound();
    }

    public function test_event_emails_share_one_branded_layout(): void
    {
        $user = User::factory()->create();
        $registration = EventRegistration::factory()->create([
            'user_id' => $user->id,
        ]);
        $registration->load('event');

        $confirmed = (new RegistrationConfirmedNotification($registration))->toMail($user)->render();
        $reminder = (new EventReminderNotification($registration->event))->toMail($user)->render();
        $claim = (new WaitlistOfferNotification($registration))->toMail($user)->render();

        foreach ([$confirmed, $reminder, $claim] as $html) {
            $this->assertStringContainsString(AppConstant::APP_NAME, $html);
            $this->assertStringContainsString('#d14332', $html);
            $this->assertStringContainsString($registration->event->title, $html);
        }

        $this->assertStringContainsString(MailNoticeConstant::GREETING_CONFIRMED, $confirmed);
        $this->assertStringContainsString(MailNoticeConstant::GREETING_REMINDER, $reminder);
        $this->assertStringContainsString(MailNoticeConstant::GREETING_CLAIM, $claim);
        $this->assertStringContainsString(route(RouteConstant::EVENTS_SHOW, $registration->event), $claim);
    }

    public function test_the_certificate_pdf_uses_the_pass_layout(): void
    {
        $html = view('pdf.certificate', [
            'appName' => AppConstant::APP_NAME,
            'participantName' => 'Amina Khan',
            'eventTitle' => 'Harbor Night Market',
            'issuedAt' => '2026-11-07',
            'verificationCode' => 'ABCD1234EFGH',
            'venue' => 'Studio Hall',
        ])->render();

        $this->assertStringContainsString('Gate pass', $html);
        $this->assertStringContainsString('Amina Khan', $html);
        $this->assertStringContainsString('Harbor Night Market', $html);

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'landscape')->output();
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_status_pages_and_the_install_prompt_are_present(): void
    {
        $this->get('/missing-campus-page')
            ->assertNotFound()
            ->assertSee(StatusPageConstant::LABEL_NOT_FOUND);

        $this->get(route(RouteConstant::OFFLINE))
            ->assertOk()
            ->assertSee(StatusPageConstant::LABEL_OFFLINE);

        $server = view('errors.500')->render();
        $this->assertStringContainsString(StatusPageConstant::LABEL_SERVER, $server);

        $this->get(route(RouteConstant::EVENTS_INDEX))
            ->assertOk()
            ->assertSee(PwaConstant::LABEL_INSTALL);
    }

    public function test_the_admin_panel_uses_the_brand_palette(): void
    {
        $panel = Filament::getPanel('admin');
        $colors = $panel->getColors();

        $this->assertSame('DM Sans', $panel->getFontFamily());
        $this->assertSame('Fraunces', $panel->getSerifFontFamily());
        $this->assertArrayHasKey('primary', $colors);
        $this->assertArrayHasKey('danger', $colors);
        $this->assertStringContainsString('#e85d4c', file_get_contents(resource_path('css/filament/admin/theme.css')));
    }
}
