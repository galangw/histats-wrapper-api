<?php

declare(strict_types=1);

namespace Histats;

use Histats\Exception\AuthenticationException;
use Histats\Exception\InvalidSiteException;
use Histats\Http\BrowserClient;
use Histats\Model\DateRange;
use Histats\Model\GeolocationStats;
use Histats\Model\OnlineVisitors;
use Histats\Model\ReferrerStats;
use Histats\Model\SearchEngineStats;
use Histats\Model\Site;
use Histats\Model\Summary;
use Histats\Model\TrafficStats;
use Histats\Parser\StatsParser;

class HistatsClient implements HistatsClientInterface
{
    private const BASE_URL = 'https://www.histats.com';
    
    private BrowserClient $browserClient;
    private StatsParser $parser;
    private ?int $selectedSiteId = null;
    private ?string $email = null;
    private ?string $password = null;
    private bool $isAuthenticated = false;

    public function __construct(?Config $config = null)
    {
        $config = $config ?? new Config();
        $this->browserClient = new BrowserClient($config);
        $this->parser = new StatsParser();
    }

    public function login(string $email, string $password): bool
    {
        $this->email = $email;
        $this->password = $password;
        
        try {
            $this->isAuthenticated = $this->browserClient->login($email, $password);
            return $this->isAuthenticated;
        } catch (\Exception $e) {
            $this->isAuthenticated = false;
            return false;
        }
    }

    public function logout(): void
    {
        try {
            $this->browserClient->get(self::BASE_URL . '/viewstats/?DOLOGOUT=1');
        } catch (\Exception $e) {
            // Ignore logout errors
        }
        $this->browserClient->close();
        $this->email = null;
        $this->password = null;
        $this->selectedSiteId = null;
        $this->isAuthenticated = false;
    }

    public function isAuthenticated(): bool
    {
        return $this->isAuthenticated && $this->browserClient->isLoggedIn();
    }

    /**
     * @return Site[]
     */
    public function getSites(): array
    {
        $this->ensureAuthenticated();
        
        // Navigate to control panel (site list)
        $html = $this->browserClient->get(self::BASE_URL . '/viewstats/?act=1', 3000);
        
        return $this->parser->parseSiteList($html);
    }

    public function selectSite(int $siteId): void
    {
        $this->ensureAuthenticated();
        
        // Validate site exists (optional - can be skipped for performance)
        $this->selectedSiteId = $siteId;
    }

    public function getSelectedSiteId(): ?int
    {
        return $this->selectedSiteId;
    }

    public function getSummary(?DateRange $range = null): Summary
    {
        $this->ensureAuthenticated();
        $this->ensureSiteSelected();
        
        // Navigate to summary page
        $url = self::BASE_URL . "/viewstats/?act=2&sid={$this->selectedSiteId}";
        $html = $this->browserClient->get($url, 3000);
        
        return $this->parser->parseSummaryPage($html);
    }

    public function getTrafficStats(?DateRange $range = null): TrafficStats
    {
        $this->ensureAuthenticated();
        $this->ensureSiteSelected();
        
        // Navigate to daily stats page (act=4)
        $url = self::BASE_URL . "/viewstats/?act=4&sid={$this->selectedSiteId}";
        $html = $this->browserClient->get($url, 3000);
        
        return $this->parser->parseTrafficPage($html);
    }

    public function getOnlineVisitors(): OnlineVisitors
    {
        $this->ensureAuthenticated();
        $this->ensureSiteSelected();
        
        // Navigate to online visitors page (act=6)
        $url = self::BASE_URL . "/viewstats/?act=6&sid={$this->selectedSiteId}";
        $html = $this->browserClient->get($url, 3000);
        
        return $this->parser->parseOnlinePage($html);
    }

    public function getGeolocation(?DateRange $range = null): GeolocationStats
    {
        $this->ensureAuthenticated();
        $this->ensureSiteSelected();
        
        // Navigate to countries page (act=7)
        $url = self::BASE_URL . "/viewstats/?act=7&sid={$this->selectedSiteId}";
        $html = $this->browserClient->get($url, 3000);
        
        return $this->parser->parseGeolocationPage($html);
    }

    public function getReferrers(?DateRange $range = null): ReferrerStats
    {
        $this->ensureAuthenticated();
        $this->ensureSiteSelected();
        
        // Navigate to referrers page (act=8)
        $url = self::BASE_URL . "/viewstats/?act=8&sid={$this->selectedSiteId}";
        $html = $this->browserClient->get($url, 3000);
        
        return $this->parser->parseReferrerPage($html);
    }

    public function getSearchEngines(?DateRange $range = null): SearchEngineStats
    {
        $this->ensureAuthenticated();
        $this->ensureSiteSelected();
        
        // Navigate to search engines page (act=9)
        $url = self::BASE_URL . "/viewstats/?act=9&sid={$this->selectedSiteId}";
        $html = $this->browserClient->get($url, 3000);
        
        return $this->parser->parseSearchEnginePage($html);
    }

    /**
     * Get raw HTML from any Histats page (for debugging).
     */
    public function getRawHtml(string $url): string
    {
        $this->ensureAuthenticated();
        return $this->browserClient->get($url, 3000);
    }

    private function ensureAuthenticated(): void
    {
        if (!$this->isAuthenticated()) {
            if ($this->email !== null && $this->password !== null) {
                // Auto re-authenticate
                $this->login($this->email, $this->password);
            } else {
                throw new AuthenticationException('Not authenticated. Please call login() first.');
            }
        }
    }

    private function ensureSiteSelected(): void
    {
        if ($this->selectedSiteId === null) {
            throw new InvalidSiteException('No site selected. Please call selectSite() first.');
        }
    }

    public function __destruct()
    {
        $this->browserClient->close();
    }
}
