<?php

declare(strict_types=1);

namespace Histats\Model;

class GeolocationStats
{
    public function __construct(
        public array $countries,
        public array $cities,
        public DateRange $period
    ) {}
}
