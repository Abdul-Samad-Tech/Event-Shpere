<?php

namespace App\Services;

use App\Constants\MailtoConstant;

class MailtoService
{
    public function mailtoUrl(?string $to, string $subject, string $body): string
    {
        $query = http_build_query([
            'subject' => $subject,
            'body' => $body,
        ], '', '&', PHP_QUERY_RFC3986);

        $address = filled($to) ? rawurlencode($to) : '';

        return 'mailto:'.$address.'?'.$query;
    }

    public function gmailUrl(?string $to, string $subject, string $body): string
    {
        $query = [
            'view' => 'cm',
            'fs' => '1',
            'su' => $subject,
            'body' => $body,
        ];

        if (filled($to)) {
            $query['to'] = $to;
        }

        return MailtoConstant::GMAIL_COMPOSE_BASE.'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
}
