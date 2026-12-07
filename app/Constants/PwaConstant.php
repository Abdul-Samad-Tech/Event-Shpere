<?php

namespace App\Constants;

final class PwaConstant
{
    public const CACHE_NAME = 'eventsphere-pwa-v2';

    public const MANIFEST_PATH = '/manifest.webmanifest';

    public const SERVICE_WORKER_PATH = '/sw.js';

    public const OFFLINE_PATH = '/offline';

    public const THEME_COLOR = '#0b3d4a';

    public const BACKGROUND_COLOR = '#071a28';

    public const LABEL_INSTALL = 'Install EventSphere';

    public const LABEL_INSTALL_BODY = 'Add EventSphere to your home screen for tickets and check-in.';

    public const LABEL_INSTALL_DISMISS = 'Not now';

    public const DISMISS_KEY = 'eventsphere-pwa-dismissed';
}
