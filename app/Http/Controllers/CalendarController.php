<?php

namespace App\Http\Controllers;

use App\Constants\AppConstant;
use App\Constants\ShowEventConstant;
use App\Models\Event;
use App\Services\EventLocationService;
use App\Services\SessionScheduleService;
use Carbon\Carbon;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\IcalendarGenerator\Components\Calendar;
use Spatie\IcalendarGenerator\Components\Event as IcalEvent;

class CalendarController extends Controller
{
    public function download(Request $request, Event $event, EventLocationService $eventLocationService): Response
    {
        $startAt = DateTimeImmutable::createFromInterface($event->start_at);
        $endAt = DateTimeImmutable::createFromInterface($event->end_at);

        $icalEvent = IcalEvent::create($event->title)
            ->uniqueIdentifier('event-'.$event->id.'@eventsphere')
            ->description((string) $event->description)
            ->address($eventLocationService->calendarAddress($event))
            ->startsAt($startAt)
            ->endsAt($endAt);

        $calendar = Calendar::create(AppConstant::APP_NAME)
            ->event($icalEvent);

        $filename = $event->slug.'.ics';
        $disposition = $request->boolean(ShowEventConstant::CALENDAR_INLINE) ? 'inline' : 'attachment';

        return $this->calendarResponse($calendar->get(), $filename, $disposition);
    }

    public function schedule(Request $request, SessionScheduleService $sessions): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        $day = Carbon::parse($request->string('day')->toString() ?: Carbon::now('UTC')->toDateString());
        $filename = 'my-schedule-'.$day->format('Y-m-d').'.ics';

        return $this->calendarResponse($sessions->ics($user, $day), $filename, 'attachment');
    }

    private function calendarResponse(string $body, string $filename, string $disposition): Response
    {
        return response($body, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
        ]);
    }
}
