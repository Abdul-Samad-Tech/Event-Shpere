<?php

use App\Constants\RoleConstant;
use App\Constants\RouteConstant;
use App\Constants\SkeletonConstant;
use App\Http\Controllers\AttendanceExportController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CheckInSyncController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoLoginController;
use App\Http\Controllers\EventBookmarkController;
use App\Http\Controllers\EventDayController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HomeShareImageController;
use App\Http\Controllers\LegacyCertificateVerifyController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\RecapImageController;
use App\Http\Controllers\ShareImageController;
use App\Http\Controllers\VenueLayoutController;
use App\Livewire\Attendance\CheckInList;
use App\Livewire\Attendance\QrScanner;
use App\Livewire\Certificates\VerifyCertificate;
use App\Livewire\Dashboard\OrganizerDashboard;
use App\Livewire\Dashboard\ParticipantDashboard;
use App\Livewire\Events\BrowseEvents;
use App\Livewire\Events\CreateEventForm;
use App\Livewire\Events\EditEventForm;
use App\Livewire\Events\ShowEvent;
use App\Livewire\Gamification\Leaderboard;
use App\Livewire\Onboarding\ParticipantOnboarding;
use App\Livewire\Pages\ContactPage;
use App\Livewire\Schedule\MySchedule;
use App\Livewire\Societies\SocietyProfile;
use App\Livewire\Teams\TeamJoin;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name(RouteConstant::HOME);

Route::post('/locale', [LocaleController::class, 'update'])->name(RouteConstant::LOCALE_UPDATE);

Route::get('/societies/{society:slug}', SocietyProfile::class)->name(RouteConstant::SOCIETIES_SHOW);

Route::get('/teams/join/{token}', TeamJoin::class)->name(RouteConstant::TEAMS_JOIN);

Route::get('/events', BrowseEvents::class)
    ->lazy(SkeletonConstant::LAZY_ON_LOAD)
    ->name(RouteConstant::EVENTS_INDEX);

Route::get('/events/create', CreateEventForm::class)
    ->middleware(['auth', 'role:'.RoleConstant::ROLE_ORGANIZER.'|'.RoleConstant::ROLE_ADMIN])
    ->name(RouteConstant::EVENTS_CREATE);

Route::middleware(['auth', 'role:'.RoleConstant::ROLE_ORGANIZER.'|'.RoleConstant::ROLE_ADMIN])->group(function (): void {
    Route::get('/events/{event:slug}/edit', EditEventForm::class)->name(RouteConstant::EVENTS_EDIT);
    Route::get('/organizer/events/{event:slug}/scan', QrScanner::class)->name(RouteConstant::EVENTS_SCAN);
    Route::get('/organizer/events/{event:slug}/check-ins', CheckInList::class)
        ->lazy(SkeletonConstant::LAZY_ON_LOAD)
        ->name(RouteConstant::EVENTS_CHECKIN);
    Route::get('/organizer/events/{event:slug}/check-in/roster', [CheckInSyncController::class, 'roster'])
        ->name(RouteConstant::EVENTS_CHECKIN_ROSTER);
    Route::post('/organizer/events/{event:slug}/check-in/sync', [CheckInSyncController::class, 'sync'])
        ->name(RouteConstant::EVENTS_CHECKIN_SYNC);
    Route::get('/organizer/events/{event:slug}/attendance.xlsx', AttendanceExportController::class)
        ->name(RouteConstant::EVENTS_ATTENDANCE_EXPORT);
});

Route::get('/share/home.png', HomeShareImageController::class)
    ->name(RouteConstant::SHARE_HOME);

Route::get('/events/{event:slug}/share.png', ShareImageController::class)
    ->name(RouteConstant::EVENTS_SHARE_IMAGE);

Route::get('/events/{event:slug}/recap.png', RecapImageController::class)
    ->middleware(['auth'])
    ->name(RouteConstant::EVENTS_RECAP_IMAGE);

Route::view('/offline', 'offline')->name(RouteConstant::OFFLINE);

Route::get('/events/{event:slug}', ShowEvent::class)->name(RouteConstant::EVENTS_SHOW);

Route::post('/events/{event}/bookmark', EventBookmarkController::class)
    ->middleware(['auth'])
    ->name(RouteConstant::EVENTS_BOOKMARK);

Route::post('/demo/login', DemoLoginController::class)
    ->name(RouteConstant::DEMO_LOGIN);

Route::get('/events/{event:slug}/venue-layout', [VenueLayoutController::class, 'show'])
    ->name(RouteConstant::EVENTS_VENUE_LAYOUT);

Route::get('/schedule', MySchedule::class)
    ->middleware(['auth'])
    ->name(RouteConstant::SCHEDULE);

Route::get('/schedule.ics', [CalendarController::class, 'schedule'])
    ->middleware(['auth'])
    ->name(RouteConstant::SCHEDULE_ICS);

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth'])
    ->name(RouteConstant::DASHBOARD);

Route::get('/dashboard/organizer', OrganizerDashboard::class)
    ->middleware(['auth', 'role:'.RoleConstant::ROLE_ORGANIZER.'|'.RoleConstant::ROLE_ADMIN])
    ->lazy(SkeletonConstant::LAZY_ON_LOAD)
    ->name(RouteConstant::DASHBOARD_ORGANIZER);

Route::get('/onboarding', ParticipantOnboarding::class)
    ->middleware(['auth'])
    ->name(RouteConstant::ONBOARDING);

Route::get('/dashboard/participant', ParticipantDashboard::class)
    ->middleware(['auth'])
    ->lazy(SkeletonConstant::LAZY_ON_LOAD)
    ->name(RouteConstant::DASHBOARD_PARTICIPANT);

Route::get('/dashboard/event-day', [EventDayController::class, 'show'])
    ->middleware(['auth'])
    ->name(RouteConstant::DASHBOARD_EVENT_DAY);

Route::get('/verify/{code?}', VerifyCertificate::class)->name(RouteConstant::CERTIFICATES_VERIFY);

Route::get('/certificates/verify/{code?}', LegacyCertificateVerifyController::class);

Route::middleware(['auth'])->group(function (): void {
    Route::get('/certificates/{certificate}/download', [CertificateController::class, 'download'])
        ->name(RouteConstant::CERTIFICATES_DOWNLOAD);
    Route::get('/certificates/{certificate}/print', [CertificateController::class, 'printView'])
        ->name(RouteConstant::CERTIFICATES_PRINT);
    Route::get('/certificates/{certificate}/preview', [CertificateController::class, 'previewPdf'])
        ->name(RouteConstant::CERTIFICATES_PREVIEW);
});

Route::get('/leaderboard', Leaderboard::class)
    ->lazy(SkeletonConstant::LAZY_ON_LOAD)
    ->name(RouteConstant::LEADERBOARD);

Route::get('/contact', ContactPage::class)->name(RouteConstant::CONTACT);

Route::get('/calendar/events/{event:slug}.ics', [CalendarController::class, 'download'])
    ->name(RouteConstant::CALENDAR_DOWNLOAD);

Route::view('/profile', 'profile')
    ->middleware(['auth'])
    ->name(RouteConstant::PROFILE);

if (app()->environment('local')) {
    Route::view('/design-system', 'design-system')->name(RouteConstant::DESIGN_SYSTEM);
    Route::view('/design-lab', 'design-lab')->name(RouteConstant::DESIGN_LAB);
}

require __DIR__.'/auth.php';
