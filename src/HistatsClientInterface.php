<?php

declare(strict_types=1);

namespace Histats;

use Histats\Model\DateRange;
use Histats\Model\GeolocationStats;
use Histats\Model\OnlineVisitors;
use Histats\Model\ReferrerStats;
use Histats\Model\SearchEngineStats;
use Histats\Model\Site;
use Histats\Model\Summary;
use Histats\Model\TrafficStats;

interface HistatsClientInterface
{
    public function login(string $email, string $password): bool;
    public function logout(): void;
    public function isAuthenticated(): bool;
    
    /**
     * @return Site[]
     */
    public function getSites(): array;
    public function selectSite(int $siteId): void;
    
    public function getSummary(?DateRange $range = null): Summary;
    public function getTrafficStats(?DateRange $range = null): TrafficStats;
    public function getOnlineVisitors(): OnlineVisitors;
    public function getGeolocation(?DateRange $range = null): GeolocationStats;
    public function getReferrers(?DateRange $range = null): ReferrerStats;
    public function getSearchEngines(?DateRange $range = null): SearchEngineStats;
}
