<?php

namespace App\Constants;

final class ShowEventConstant
{
    public const TAB_OVERVIEW = 'overview';

    public const TAB_AGENDA = 'agenda';

    public const TAB_VENUE = 'venue';

    public const TAB_GALLERY = 'gallery';

    public const TAB_FEEDBACK = 'feedback';

    public const LABEL_OVERVIEW = 'Overview';

    public const LABEL_GALLERY = 'Gallery';

    public const LABEL_FEEDBACK = 'Feedback';

    public const LABEL_SHARE = 'Share';

    public const LABEL_COPY_LINK = 'Copy link';

    public const LABEL_LINK_COPIED = 'Link copied';

    public const LABEL_SHARE_X = 'Share on X';

    public const LABEL_SHARE_FACEBOOK = 'Share on Facebook';

    public const LABEL_ADD_CALENDAR = 'Add to calendar';

    public const LABEL_GOOGLE = 'Google';

    public const LABEL_APPLE = 'Apple';

    public const LABEL_ICS = 'ICS';

    public const LABEL_SLIDE = 'Slide to register';

    public const LABEL_REGISTERING = 'Registering…';

    public const LABEL_YOUR_TICKET = 'Your ticket';

    public const LABEL_ON_WAITLIST = 'On the waitlist';

    public const LABEL_WHEN = 'When';

    public const LABEL_CAPACITY = 'Capacity';

    public const LABEL_ORGANIZER = 'Organizer';

    public const LABEL_SEATS_UNIT = 'seats';

    public const LABEL_REGISTER = 'Register';

    public const LABEL_REGISTRATION = 'Registration';

    public const LABEL_SIGN_IN_TO_REGISTER = 'Sign in to register for this event.';

    public const LABEL_LOG_IN_TO_REGISTER = 'Log in to register';

    public const LABEL_REGISTERED_FEEDBACK = 'Feedback is open below.';

    public const LABEL_CANCEL_REGISTRATION = 'Cancel registration';

    public const LABEL_CANCEL_REGISTRATION_TITLE = 'Cancel registration?';

    public const LABEL_CANCEL_REGISTRATION_BODY = 'A waitlisted participant may take your seat.';

    public const LABEL_CANCEL_CONFIRM = 'Yes, cancel';

    public const LABEL_CANCELLED_TOAST = 'Registration cancelled';

    public const LABEL_RESTORED = 'Your registration was restored.';

    public const LABEL_ON_WAITLIST_DETAIL = 'You are on the waitlist.';

    public const LABEL_LEAVE_WAITLIST = 'Leave waitlist';

    public const LABEL_LEAVE_WAITLIST_TITLE = 'Leave waitlist?';

    public const LABEL_WHY_FITS = 'Why this fits you';

    public const LABEL_GOING = "Who's going";

    public const LABEL_GOING_EMPTY = 'No one has chosen to appear yet.';

    public const LABEL_LIVE_STATE = 'Live state';

    public const LABEL_NOW = 'Now';

    public const LABEL_NEXT = 'Next';

    public const LABEL_NEXT_NONE = 'Nothing else is queued';

    public const LABEL_LATEST = 'Latest announcement';

    public const LABEL_RELATED = 'Related events';

    public const LABEL_SWIPE_TABS = GestureConstant::LABEL_HINT_SWIPE_TABS;

    public const GOING_PREVIEW = 5;

    public const RELATED_LIMIT = 3;

    public const TAB_SWIPE_PX = GestureConstant::SWIPE_TAB_PX;

    public const SHARE_X = 'https://twitter.com/intent/tweet';

    public const SHARE_FACEBOOK = 'https://www.facebook.com/sharer/sharer.php';

    public const CALENDAR_GOOGLE = 'https://calendar.google.com/calendar/render';

    public const CALENDAR_INLINE = 'inline';

    /**
     * @var list<string>
     */
    public const TABS = [
        self::TAB_OVERVIEW,
        self::TAB_AGENDA,
        self::TAB_VENUE,
        self::TAB_GALLERY,
        self::TAB_FEEDBACK,
    ];
}
