<?php

namespace App\Constants;

final class SessionConstant
{
    public const TITLE_MAX = 255;

    public const SPEAKER_MAX = 255;

    public const BIO_MAX = 2000;

    public const TRACK_MAX = 120;

    public const ROOM_MAX = 120;

    public const LABEL_AGENDA = 'Agenda';

    public const LABEL_SESSIONS = 'Sessions';

    public const LABEL_ADD_SESSION = 'Add session';

    public const LABEL_REMOVE_SESSION = 'Remove session';

    public const LABEL_TITLE = 'Session title';

    public const LABEL_SPEAKER = 'Speaker';

    public const LABEL_BIO = 'Speaker bio';

    public const LABEL_TRACK = 'Track';

    public const LABEL_ROOM = 'Room';

    public const LABEL_STARTS = 'Starts (UTC)';

    public const LABEL_ENDS = 'Ends (UTC)';

    public const LABEL_CAPACITY = 'Session capacity';

    public const LABEL_ALL_TRACKS = 'All tracks';

    public const LABEL_ADD = 'Add to My Schedule';

    public const LABEL_ADD_ANYWAY = 'Add anyway';

    public const LABEL_ON_SCHEDULE = 'On your schedule';

    public const LABEL_REMOVE = 'Remove';

    public const LABEL_FULL = 'Full';

    public const LABEL_SEATS = 'Seats left';

    public const LABEL_EMPTY = 'No sessions on this agenda yet.';

    public const LABEL_DAY_EMPTY = 'Nothing on this day yet.';

    public const LABEL_SCHEDULE_EMPTY_TITLE = 'Your schedule is empty';

    public const LABEL_SCHEDULE_EMPTY_HELP = 'Sessions you add from event agendas will appear here.';

    public const LABEL_EXPORT = 'Download .ics';

    public const LABEL_PREVIOUS_DAY = 'Previous day';

    public const LABEL_NEXT_DAY = 'Next day';

    public const LABEL_OPEN_SCHEDULE = 'Open my schedule';

    public const MESSAGE_TITLE = 'Each session needs a title.';

    public const MESSAGE_ENDS = 'A session has to end after it starts.';

    public const MESSAGE_FULL = 'This session is full.';

    public const MESSAGE_ADDED = 'Added to your schedule.';

    public const MESSAGE_REMOVED = 'Removed from your schedule.';

    public const DATE_DAY = 'l, M j';

    /**
     * @param  list<string>  $titles
     */
    public static function conflictMessage(array $titles): string
    {
        return 'This overlaps '.implode(', ', $titles).'. You can still add it.';
    }
}
