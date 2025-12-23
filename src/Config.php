<?php

declare(strict_types=1);

namespace Histats;

class Config
{
    public function __construct(
        public int $timeout = 30,
        public int $retryAttempts = 3,
        public int $retryDelay = 1000,
        public ?string $cookieFile = null,
        public ?string $userAgent = 'Histats-API-Wrapper/1.0'
    ) {}
}
