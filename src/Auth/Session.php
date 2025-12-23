<?php

declare(strict_types=1);

namespace Histats\Auth;

use DateTime;

class Session
{
    public function __construct(
        public string $sessionId,
        public array $cookies,
        public DateTime $createdAt,
        public DateTime $expiresAt,
        public bool $isValid = true
    ) {}

    public function isExpired(): bool
    {
        return new DateTime() > $this->expiresAt;
    }
}
