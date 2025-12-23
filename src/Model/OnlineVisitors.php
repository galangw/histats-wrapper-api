<?php

declare(strict_types=1);

namespace Histats\Model;

use DateTime;

class OnlineVisitors
{
    /**
     * @param Visitor[] $visitors
     */
    public function __construct(
        public int $count,
        public array $visitors,
        public DateTime $timestamp
    ) {}
}
