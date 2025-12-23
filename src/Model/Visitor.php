<?php

declare(strict_types=1);

namespace Histats\Model;

use DateTime;

class Visitor
{
    public function __construct(
        public string $ip,
        public string $country,
        public string $city,
        public string $browser,
        public string $os,
        public string $currentPage,
        public DateTime $lastActivity
    ) {}
}
