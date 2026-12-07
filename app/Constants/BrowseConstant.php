<?php

namespace App\Constants;

final class BrowseConstant
{
    public const SORT_SOONEST = 'soonest';

    public const SORT_POPULAR = 'popular';

    public const SORT_SEATS = 'seats';

    public const VIEW_GRID = 'grid';

    public const VIEW_TIMELINE = 'timeline';

    public const VIEW_LIST = 'list';

    public const VIEW_CALENDAR = 'calendar';

    public const VIEW_DISCOVER = 'discover';

    public const FILTER_SEARCH = 'search';

    public const FILTER_CATEGORY = 'category';

    public const FILTER_VENUE = 'venue';

    public const FILTER_FROM = 'from';

    public const FILTER_TO = 'to';

    public const FILTER_WHEN = 'when';

    public const FILTER_SEATS = 'seats';

    public const FILTER_SAVED = 'saved';

    public const FILTER_INTERESTS = 'interests';

    public const WHEN_TODAY = 'today';

    public const WHEN_WEEK = 'week';

    public const CHIP_TODAY = 'today';

    public const CHIP_WEEK = 'week';

    public const CHIP_SEATS = 'seats';

    public const CHIP_SAVED = 'saved';

    public const CHIP_INTERESTS = 'interests';

    public const RELAX_DATE = 'date';

    public const RELAX_SEATS = 'seats';

    public const RELAX_SAVED = 'saved';

    public const RELAX_INTERESTS = 'interests';

    public const SPOTLIGHT_HAPPENING = 'happening';

    public const SPOTLIGHT_CLOSING = 'closing';

    public const SESSION_VIEW = 'browse.view';

    public const CLOSING_SOON_MINUTES = 180;

    public const SUGGESTION_LIMIT = 3;

    public const ALMOST_FULL_AT = 8;

    public const CALENDAR_LIMIT = 120;

    public const LOAD_MORE_SKELETONS = 3;

    public const TONE_OPEN = 'open';

    public const TONE_SOON = 'soon';

    public const TONE_WAITLIST = 'waitlist';

    public const LABEL_SEARCH = 'Search';

    public const LABEL_CATEGORY = 'Category';

    public const LABEL_FROM = 'From';

    public const LABEL_TO = 'To';

    public const LABEL_SORT = 'Sort';

    public const LABEL_SOONEST = 'Soonest';

    public const LABEL_POPULAR = 'Most popular';

    public const LABEL_SEATS_SORT = 'Seats left';

    public const LABEL_VIEW = 'Layout';

    public const LABEL_GRID = 'Grid';

    public const LABEL_TIMELINE = 'Timeline';

    public const LABEL_LIST = 'List';

    public const LABEL_CALENDAR = 'Calendar';

    public const LABEL_DISCOVER = 'Discover';

    public const LABEL_CLEAR = 'Clear filters';

    public const LABEL_REMOVE = 'Remove filter';

    public const LABEL_SEATS_LEFT = 'seats left';

    public const LABEL_ALMOST_FULL = 'Almost full';

    public const LABEL_WAITLIST = 'Waitlist';

    public const LABEL_SAVE = 'Save event';

    public const LABEL_SAVED = 'Saved';

    public const LABEL_BOOKMARK_REMOVED = 'Bookmark removed';

    public const LABEL_UPDATING = 'Updating…';

    public const LABEL_SEARCH_HINT = 'Press / to search';

    public const PLACEHOLDER_SEARCH = 'Title, venue, location…';

    public const PLACEHOLDER_VENUE = 'Hall or campus address…';

    public const PLACEHOLDER_ALL_CATEGORIES = 'All categories';

    public const LABEL_KICKER = 'Campus calendar';

    public const LABEL_TITLE = 'Discover events';

    public const LABEL_LEDE = 'Browse approved campus events and find your next experience — live from the database.';

    public const LABEL_QUICK = 'Quick filters';

    public const LABEL_CHIP_TODAY = 'Today';

    public const LABEL_CHIP_WEEK = 'This week';

    public const LABEL_CHIP_SEATS = 'Seats left';

    public const LABEL_CHIP_SAVED = 'Bookmarked';

    public const LABEL_CHIP_INTERESTS = 'My interests';

    public const LABEL_HAPPENING = 'Happening now';

    public const LABEL_CLOSING = 'Closing soon';

    public const LABEL_REGISTER = 'Register';

    public const LABEL_GESTURE_HINT = 'Swipe a card right to bookmark it. Hold for register, share, and calendar.';

    public const LABEL_PREVIOUS_MONTH = 'Previous month';

    public const LABEL_NEXT_MONTH = 'Next month';

    public const LABEL_EMPTY_FILTERS = 'No events match your filters';

    public const LABEL_EMPTY_NONE = 'No events yet';

    public const LABEL_EMPTY_FILTERS_HELP = 'The closest matches are below. Relax a filter to see them.';

    public const LABEL_EMPTY_NONE_HELP = 'Organizers can create events from the dashboard. Approved events will appear here automatically.';

    public const LABEL_RELAX_DATE = 'Relax the date';

    public const LABEL_SUGGEST_DATE = 'Closest events outside that date';

    public const LABEL_SUGGEST_CATEGORY = 'Nearby category';

    public const LABEL_TRY_CATEGORY = 'Try :category';

    public const LABEL_RELAX_SEATS = 'Include full events';

    public const LABEL_RELAX_SAVED = 'Show every event';

    public const LABEL_RELAX_INTERESTS = 'Show every category';

    public const LABEL_PICK_INTERESTS = 'Pick interests';

    public const LABEL_OPEN = 'Open';

    public const LABEL_DECK_DONE = 'That\'s the deck';

    public const LABEL_DECK_DONE_HELP = 'Every card in this list has been saved or skipped.';

    public const LABEL_SHOW_MORE = 'Show more events';

    public const LABEL_GUEST_CREATE = 'Log in to create events';

    public const LABEL_ORGANIZER_CREATE = 'Create an event';

    public const MESSAGE_REGISTERED = 'You are registered for this event.';

    public const MESSAGE_WAITLISTED = 'You have been added to the waitlist.';

    public const DATE_DAY = 'l, M j';

    /**
     * @var list<string>
     */
    public const SORTS = [
        self::SORT_SOONEST,
        self::SORT_POPULAR,
        self::SORT_SEATS,
    ];

    /**
     * @var list<string>
     */
    public const VIEWS = [
        self::VIEW_GRID,
        self::VIEW_TIMELINE,
        self::VIEW_LIST,
        self::VIEW_CALENDAR,
        self::VIEW_DISCOVER,
    ];

    /**
     * @var list<string>
     */
    public const WHENS = [
        self::WHEN_TODAY,
        self::WHEN_WEEK,
    ];

    /**
     * @var list<string>
     */
    public const WEEKDAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
}
