<?php

declare(strict_types=1);

namespace Histats\Model;

class Summary
{
    public function __construct(
        public int $totalVisitors,
        public int $totalPageViews,
        public int $uniqueVisitors,
        public int $returningVisitors,
        public float $bounceRate,
        public float $avgTimeOnSite,
        public DateRange $period,
        public int $todayVisitors = 0,
        public int $todayPageViews = 0,
        public int $usersOnline = 0,
        public float $pageViewsPerVisit = 0.0
    ) {}
}
