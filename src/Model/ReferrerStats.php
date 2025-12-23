<?php

declare(strict_types=1);

namespace Histats\Model;

class ReferrerStats
{
    public function __construct(
        public array $sites,
        public array $socialNetworks,
        public int $directTraffic,
        public DateRange $period
    ) {}
}
