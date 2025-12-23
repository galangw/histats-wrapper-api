<?php

declare(strict_types=1);

namespace Histats\Model;

use DateTime;

class DateRange
{
    public function __construct(
        public DateTime $start,
        public DateTime $end
    ) {}

    public static function today(): self
    {
        $today = new DateTime('today');
        return new self($today, $today);
    }

    public static function yesterday(): self
    {
        $yesterday = new DateTime('yesterday');
        return new self($yesterday, $yesterday);
    }

    public static function last7Days(): self
    {
        return new self(
            new DateTime('-7 days'),
            new DateTime('today')
        );
    }

    public static function last30Days(): self
    {
        return new self(
            new DateTime('-30 days'),
            new DateTime('today')
        );
    }

    public static function thisMonth(): self
    {
        return new self(
            new DateTime('first day of this month'),
            new DateTime('today')
        );
    }

    public static function custom(DateTime $start, DateTime $end): self
    {
        return new self($start, $end);
    }
}
