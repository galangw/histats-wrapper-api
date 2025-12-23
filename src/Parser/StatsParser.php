<?php

declare(strict_types=1);

namespace Histats\Parser;

use DateTime;
use DOMDocument;
use DOMXPath;
use Histats\Exception\ParseException;
use Histats\Model\DateRange;
use Histats\Model\GeolocationStats;
use Histats\Model\OnlineVisitors;
use Histats\Model\ReferrerStats;
use Histats\Model\SearchEngineStats;
use Histats\Model\Site;
use Histats\Model\Summary;
use Histats\Model\TrafficStats;
use Histats\Parser\Extractors\OnlineExtractor;
use Histats\Parser\Extractors\SiteListExtractor;
use Histats\Parser\Extractors\SummaryExtractor;
use Histats\Parser\Extractors\TrafficExtractor;

class StatsParser implements StatsParserInterface
{
    private SummaryExtractor $summaryExtractor;
    private TrafficExtractor $trafficExtractor;
    private OnlineExtractor $onlineExtractor;
    private SiteListExtractor $siteListExtractor;

    public function __construct()
    {
        $this->summaryExtractor = new SummaryExtractor();
        $this->trafficExtractor = new TrafficExtractor();
        $this->onlineExtractor = new OnlineExtractor();
        $this->siteListExtractor = new SiteListExtractor();
    }

    public function parseSummaryPage(string $html): Summary
    {
        return $this->summaryExtractor->extract($html);
    }

    public function parseTrafficPage(string $html): TrafficStats
    {
        return $this->trafficExtractor->extract($html);
    }

    public function parseOnlinePage(string $html): OnlineVisitors
    {
        return $this->onlineExtractor->extract($html);
    }

    public function parseGeolocationPage(string $html): GeolocationStats
    {
        if (empty(trim($html))) {
            throw new ParseException('Empty HTML content');
        }

        $dom = new DOMDocument();
        @$dom->loadHTML($html, LIBXML_NOERROR);
        $xpath = new DOMXPath($dom);

        $countries = $this->extractKeyValuePairs($xpath, "//table[contains(@class, 'country')]//tr", 'country');
        $cities = $this->extractKeyValuePairs($xpath, "//table[contains(@class, 'city')]//tr", 'city');

        return new GeolocationStats(
            countries: $countries,
            cities: $cities,
            period: DateRange::today()
        );
    }

    public function parseReferrerPage(string $html): ReferrerStats
    {
        if (empty(trim($html))) {
            throw new ParseException('Empty HTML content');
        }

        $dom = new DOMDocument();
        @$dom->loadHTML($html, LIBXML_NOERROR);
        $xpath = new DOMXPath($dom);

        $sites = $this->extractKeyValuePairs($xpath, "//table[contains(@class, 'referrer')]//tr", 'site');
        $socialNetworks = $this->extractKeyValuePairs($xpath, "//table[contains(@class, 'social')]//tr", 'network');
        
        $directNode = $xpath->query("//td[contains(text(), 'Direct')]/following-sibling::td | //span[@class='direct-traffic']");
        $directTraffic = $directNode && $directNode->length > 0 
            ? (int) preg_replace('/[^0-9]/', '', $directNode->item(0)->textContent) 
            : 0;

        return new ReferrerStats(
            sites: $sites,
            socialNetworks: $socialNetworks,
            directTraffic: $directTraffic,
            period: DateRange::today()
        );
    }

    public function parseSearchEnginePage(string $html): SearchEngineStats
    {
        if (empty(trim($html))) {
            throw new ParseException('Empty HTML content');
        }

        $dom = new DOMDocument();
        @$dom->loadHTML($html, LIBXML_NOERROR);
        $xpath = new DOMXPath($dom);

        $engines = $this->extractKeyValuePairs($xpath, "//table[contains(@class, 'engine')]//tr", 'engine');
        $keywords = $this->extractKeyValuePairs($xpath, "//table[contains(@class, 'keyword')]//tr", 'keyword');

        return new SearchEngineStats(
            engines: $engines,
            keywords: $keywords,
            period: DateRange::today()
        );
    }

    /**
     * @return Site[]
     */
    public function parseSiteList(string $html): array
    {
        return $this->siteListExtractor->extract($html);
    }

    private function extractKeyValuePairs(DOMXPath $xpath, string $query, string $type): array
    {
        $result = [];
        $rows = $xpath->query($query);

        if ($rows !== false) {
            foreach ($rows as $row) {
                $keyNode = $xpath->query(".//td[1] | .//span[@class='{$type}']", $row);
                $valueNode = $xpath->query(".//td[2] | .//span[@class='count']", $row);

                if ($keyNode && $keyNode->length > 0 && $valueNode && $valueNode->length > 0) {
                    $key = trim($keyNode->item(0)->textContent);
                    $value = (int) preg_replace('/[^0-9]/', '', $valueNode->item(0)->textContent);

                    if (!empty($key) && $key !== ucfirst($type)) {
                        $result[$key] = $value;
                    }
                }
            }
        }

        return $result;
    }
}
