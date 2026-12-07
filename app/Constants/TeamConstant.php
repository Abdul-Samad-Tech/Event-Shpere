<?php

namespace App\Constants;

final class TeamConstant
{
    public const NAME_MAX = 80;

    public const TOKEN_LENGTH = 40;

    public const INVITE_HOURS = 72;

    public const ROLE_LEADER = 'leader';

    public const ROLE_MEMBER = 'member';

    public const LABEL_TEAM_SIZE = 'Team size';

    public const LABEL_SIZE_MIN = 'Minimum team size';

    public const LABEL_SIZE_MAX = 'Maximum team size';

    public const LABEL_DEADLINE = 'Roster deadline (UTC)';

    public const HINT_SIZE = 'Leave both empty when people register on their own. Set both for hackathons, sports, and quizzes.';

    public const HINT_DEADLINE = 'Leaders can remove members until this time. If you leave it empty, the deadline is the event start.';

    public const LABEL_INDIVIDUAL = 'Individual';

    public const LABEL_BUILD_TEAM = 'Build your team';

    public const LABEL_FORM_HELP = 'Name your team, share the invite, and register together once the roster is full enough.';

    public const LABEL_TEAM_NAME = 'Team name';

    public const LABEL_CREATE = 'Create team';

    public const LABEL_INVITE = 'Invite link';

    public const LABEL_COPY = 'Copy invite link';

    public const LABEL_COPIED = 'Link copied';

    public const LABEL_REGISTER_TEAM = 'Register team';

    public const LABEL_REMOVE = 'Remove';

    public const LABEL_YOUR_TEAM = 'Your team';

    public const LABEL_MEMBERS = 'Members';

    public const LABEL_LEADER = 'Leader';

    public const LABEL_WAITING = 'Your team leader submits the registration once the roster is ready.';

    public const LABEL_ROSTER = 'Team roster';

    public const LABEL_CHECK_IN_PRESENT = 'Check in present members';

    public const LABEL_CLOSE_ROSTER = 'Close roster';

    public const LABEL_CHECKED_IN = 'Checked in';

    public const LABEL_NOT_REGISTERED = 'Not registered';

    public const MESSAGE_EXPIRED = 'This team invite has expired.';

    public const MESSAGE_INVITE_INVALID = 'This team invite is not valid.';

    public const MESSAGE_FULL = 'This team is already full.';

    public const MESSAGE_DEADLINE = 'The team roster is locked.';

    public const MESSAGE_NOT_LEADER = 'Only the team leader can do that.';

    public const MESSAGE_KEEP_LEADER = 'The team leader stays on the roster.';

    public const MESSAGE_BELOW_MIN = 'Removing this member would put the team under the minimum size.';

    public const MESSAGE_ALREADY_ON_TEAM = 'You are already on a team for this event.';

    public const MESSAGE_NOT_ON_TEAM = 'That person is not on this team.';

    public const MESSAGE_CLOSED = 'This team is no longer accepting members.';

    public const MESSAGE_INDIVIDUAL = 'This event does not use teams.';

    public const MESSAGE_NOT_READY = 'The team does not meet the size for this event.';

    public const MESSAGE_ALREADY = 'Someone on this team is already registered or waitlisted.';

    public const MESSAGE_TEAM_ONLY = 'Register your whole team together.';

    public const MESSAGE_NAME = 'Enter a team name.';

    public const MESSAGE_SIZE_PAIR = 'Set both a minimum and a maximum team size, or leave both empty.';

    public const MESSAGE_SIZE_RANGE = 'Team size must be at least 1, and the maximum must be at least the minimum and within capacity.';

    public const MESSAGE_REGISTERED = 'Your team is registered.';

    public const MESSAGE_WAITLISTED = 'Your team is on the waitlist together.';

    public const MESSAGE_REMOVED = 'That member was removed from the team.';

    public const MESSAGE_JOINED = 'You joined the team.';

    public const MESSAGE_ROSTER = 'Team roster is ready. Check in the people who are here.';

    public const MESSAGE_NONE_PRESENT = 'Choose the members who are here.';

    public static function sizeLabel(?int $min, ?int $max): string
    {
        if ($min === null || $max === null) {
            return self::LABEL_INDIVIDUAL;
        }

        return $min.'–'.$max;
    }
}
