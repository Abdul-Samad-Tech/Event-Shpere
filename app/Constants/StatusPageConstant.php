<?php

namespace App\Constants;

final class StatusPageConstant
{
    public const LABEL_NOT_FOUND = 'Page not found';

    public const BODY_NOT_FOUND = 'This link is broken or the record was removed.';

    public const LABEL_SERVER = 'Something went wrong';

    public const BODY_SERVER = 'The page could not be loaded. Try again in a moment.';

    public const LABEL_OFFLINE = 'You are offline';

    public const BODY_OFFLINE = 'EventSphere needs a connection for live tickets. Pages you already opened may still be here.';

    public const LABEL_HOME = 'Go home';

    public const LABEL_EVENTS = 'Browse events';

    public const LABEL_RETRY = 'Try again';
}
