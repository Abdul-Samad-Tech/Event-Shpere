<?php

namespace App\Enums;

enum ContactTopic: string
{
    case General = 'general';
    case Events = 'events';
    case Registration = 'registration';
    case Certificates = 'certificates';
    case Partnership = 'partnership';
    case Technical = 'technical';
}
