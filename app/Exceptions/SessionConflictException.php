<?php

namespace App\Exceptions;

use App\Constants\SessionConstant;
use InvalidArgumentException;

class SessionConflictException extends InvalidArgumentException
{
    /**
     * @param  list<string>  $titles
     */
    public function __construct(public readonly array $titles)
    {
        parent::__construct(SessionConstant::conflictMessage($titles));
    }
}
