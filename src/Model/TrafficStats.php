<?php

declare(strict_types=1);

namespace Histats\Model;

class TrafficStats
{
    public function __construct(
        public array $daily,
        public array $hourly,
        public DateRange $period
    ) {}
}
