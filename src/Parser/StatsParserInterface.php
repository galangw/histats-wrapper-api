<?php

declare(strict_types=1);

namespace Histats\Parser;

use Histats\Model\GeolocationStats;
use Histats\Model\OnlineVisitors;
use Histats\Model\ReferrerStats;
use Histats\Model\SearchEngineStats;
use Histats\Model\Site;
use Histats\Model\Summary;
use Histats\Model\TrafficStats;

interface StatsParserInterface
{
    public function parseSummaryPage(string $html): Summary;
    public function parseTrafficPage(string $html): TrafficStats;
    public function parseOnlinePage(string $html): OnlineVisitors;
    public function parseGeolocationPage(string $html): GeolocationStats;
    public function parseReferrerPage(string $html): ReferrerStats;
    public function parseSearchEnginePage(string $html): SearchEngineStats;
    
    /**
     * @return Site[]
     */
    public function parseSiteList(string $html): array;
}
