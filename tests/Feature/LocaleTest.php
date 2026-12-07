<?php

namespace Tests\Feature;

use App\Constants\LocaleConstant;
use App\Constants\RouteConstant;
use App\Livewire\Dashboard\ParticipantDashboard;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_guest_urdu_choice_sets_direction_font_and_copy(): void
    {
        $this->from(route(RouteConstant::HOME))
            ->post(route(RouteConstant::LOCALE_UPDATE), ['locale' => LocaleConstant::UR])
            ->assertRedirect(route(RouteConstant::HOME))
            ->assertCookie(LocaleConstant::COOKIE, LocaleConstant::UR);

        $home = $this->withCookie(LocaleConstant::COOKIE, LocaleConstant::UR)
            ->get(route(RouteConstant::HOME));

        $home->assertOk();
        $home->assertSee('dir="rtl"', false);
        $home->assertSee('Noto+Nastaliq+Urdu', false);
        $home->assertSee('تقریبات دیکھیں', false);
        $home->assertDontSee('Explore events', false);
    }

    public function test_english_stays_the_default_without_an_urdu_font(): void
    {
        $this->get(route(RouteConstant::HOME))
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertDontSee('Noto+Nastaliq+Urdu', false)
            ->assertSee('Explore events', false);
    }

    public function test_urdu_register_page_is_rtl_and_registration_keeps_the_locale(): void
    {
        $this->withCookie(LocaleConstant::COOKIE, LocaleConstant::UR)
            ->get(route(RouteConstant::REGISTER))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('ایونٹ اسفیئر میں شامل ہوں', false);

        App::setLocale(LocaleConstant::UR);

        Volt::test('pages.auth.register')
            ->set('name', 'Sana Malik')
            ->set('email', 'sana-locale@eventsphere.test')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('register');

        $this->assertSame(
            LocaleConstant::UR,
            User::query()->where('email', 'sana-locale@eventsphere.test')->value('locale'),
        );
    }

    public function test_saved_user_locale_wins_over_the_guest_cookie(): void
    {
        $user = User::factory()->participant()->create([
            'name' => 'Amina Khan',
            'locale' => LocaleConstant::UR,
        ]);

        $this->actingAs($user)
            ->withCookie(LocaleConstant::COOKIE, LocaleConstant::EN)
            ->get(route(RouteConstant::DASHBOARD_PARTICIPANT))
            ->assertOk()
            ->assertSee('dir="rtl"', false);

        App::setLocale(LocaleConstant::UR);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(ParticipantDashboard::class)
            ->assertSee('سلام، Amina')
            ->assertSee('آپ کا کیمپس');

        $this->actingAs($user)
            ->from(route(RouteConstant::DASHBOARD))
            ->post(route(RouteConstant::LOCALE_UPDATE), ['locale' => LocaleConstant::EN])
            ->assertCookie(LocaleConstant::COOKIE, LocaleConstant::EN);

        $this->assertSame(LocaleConstant::EN, $user->fresh()->locale);
    }

    public function test_unknown_locale_is_rejected(): void
    {
        $this->from(route(RouteConstant::HOME))
            ->post(route(RouteConstant::LOCALE_UPDATE), ['locale' => 'fr'])
            ->assertRedirect(route(RouteConstant::HOME))
            ->assertSessionHasErrors('locale');
    }
}
