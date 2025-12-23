<?php

declare(strict_types=1);

namespace Histats\Model;

class SearchEngineStats
{
    public function __construct(
        public array $engines,
        public array $keywords,
        public DateRange $period
    ) {}
}
