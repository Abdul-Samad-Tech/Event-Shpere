<?php

namespace App\Types;

final class CertificateVerification
{
    public function __construct(
        public readonly string $participantName,
        public readonly string $eventTitle,
        public readonly string $venue,
        public readonly string $issuedAtLabel,
        public readonly string $verificationCode,
    ) {
    }
}
