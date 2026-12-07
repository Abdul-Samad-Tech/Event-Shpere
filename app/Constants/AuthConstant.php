<?php

namespace App\Constants;

final class AuthConstant
{
    public const PROVIDER_GOOGLE = 'google';

    public const ERROR_GOOGLE_NOT_CONFIGURED = 'Google login is not configured. Add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in .env.';

    public const ERROR_GOOGLE_FAILED = 'Google sign-in failed. Please try again.';

    public const ERROR_GOOGLE_NO_EMAIL = 'Google did not share an email address. Use another account or register with email.';

    public const LABEL_CONTINUE_WITH_GOOGLE = 'Continue with Google';

    public const LABEL_OR_EMAIL = 'or continue with email';
}
