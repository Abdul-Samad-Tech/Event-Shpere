<?php

namespace App\Constants;

use App\Enums\ContactStatus;
use App\Enums\ContactTopic;

final class ContactConstant
{
    public const MAX_NAME = 120;

    public const MAX_EMAIL = 255;

    public const MAX_MESSAGE = 4000;

    public const RATE_LIMIT_MAX = 3;

    public const RATE_LIMIT_DECAY_SECONDS = 3600;

    public const RATE_LIMIT_KEY_PREFIX = 'contact-submit:';

    public const OFFICE_LABEL = 'Campus Events Office';

    public const OFFICE_HOURS = 'Monday–Friday, 09:00–17:00 UTC';

    public const RESPONSE_SLA = 'We typically reply within 1–2 working days.';

    public const FLASH_SUCCESS = 'Message received. We will get back to you soon.';

    public const ERROR_RATE_LIMIT = 'Too many messages from this connection. Please try again later.';

    public const ERROR_INVALID_TOPIC = 'Please choose a valid topic.';

    public const PAGE_EYEBROW = 'Campus desk';

    public const PAGE_TITLE = 'Contact us';

    public const PAGE_INTRO = 'Questions about events, registration, certificates, or partnerships — send a note and the events team will follow up.';

    public const SUBMIT_LABEL = 'Send message';

    public const SUBMITTING_LABEL = 'Sending…';

    /**
     * @return array<string, string>
     */
    public static function topicLabels(): array
    {
        return [
            ContactTopic::General->value => 'General question',
            ContactTopic::Events->value => 'Events & scheduling',
            ContactTopic::Registration->value => 'Registration & waitlist',
            ContactTopic::Certificates->value => 'Certificates',
            ContactTopic::Partnership->value => 'Sponsorship & partnership',
            ContactTopic::Technical->value => 'Technical issue',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            ContactStatus::New->value => 'New',
            ContactStatus::Read->value => 'Read',
            ContactStatus::Replied->value => 'Replied',
            ContactStatus::Archived->value => 'Archived',
        ];
    }
}
