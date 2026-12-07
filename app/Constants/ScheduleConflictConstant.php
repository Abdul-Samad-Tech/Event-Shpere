<?php

namespace App\Constants;

final class ScheduleConflictConstant
{
    /**
     * @param  list<string>  $titles
     */
    public static function message(array $titles): string
    {
        $shown = array_slice($titles, 0, 2);
        $list = implode(', ', $shown);
        $more = count($titles) > 2 ? ' and others' : '';

        return 'This overlaps '.$list.$more.'. You can still register.';
    }
}
