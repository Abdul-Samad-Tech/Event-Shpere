<?php

namespace App\Exceptions;

use App\Constants\SessionConstant;
use InvalidArgumentException;

class SessionFullException extends InvalidArgumentException
{
    public function __construct()
    {
        parent::__construct(SessionConstant::MESSAGE_FULL);
    }
}
