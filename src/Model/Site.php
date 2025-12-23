<?php

declare(strict_types=1);

namespace Histats\Model;

class Site
{
    public function __construct(
        public int $id,
        public string $name,
        public string $url,
        public int $counterId,
        public int $visitorsToday = 0,
        public int $pageViewsToday = 0,
        public int $totalVisitors = 0,
        public int $totalPageViews = 0,
        public int $usersOnline = 0
    ) {}
}
