<?php

declare(strict_types=1);

namespace Histats\Parser\Extractors;

use DOMDocument;
use DOMXPath;
use Histats\Exception\ParseException;
use Histats\Model\DateRange;
use Histats\Model\TrafficStats;

class TrafficExtractor
{
    public function extract(string $html): TrafficStats
    {
        if (empty(trim($html))) {
            throw new ParseException('Empty HTML content');
        }

        $dom = new DOMDocument();
        @$dom->loadHTML($html, LIBXML_NOERROR);
        $xpath = new DOMXPath($dom);

        $daily = $this->extractDailyStats($xpath);
        $hourly = $this->extractHourlyStats($xpath);

        return new TrafficStats(
            daily: $daily,
            hourly: $hourly,
            period: DateRange::today()
        );
    }

    private function extractDailyStats(DOMXPath $xpath): array
    {
        $daily = [];
        
        $rows = $xpath->query("//table[contains(@class, 'daily')]//tr | //div[@class='daily-stats']//div[@class='row']");
        
        if ($rows !== false) {
            foreach ($rows as $row) {
                $dateNode = $xpath->query(".//td[1] | .//span[@class='date']", $row);
                $visitorsNode = $xpath->query(".//td[2] | .//span[@class='visitors']", $row);
                $pageviewsNode = $xpath->query(".//td[3] | .//span[@class='pageviews']", $row);

                if ($dateNode && $dateNode->length > 0) {
                    $date = trim($dateNode->item(0)->textContent);
                    $visitors = $visitorsNode && $visitorsNode->length > 0 
                        ? (int) preg_replace('/[^0-9]/', '', $visitorsNode->item(0)->textContent) 
                        : 0;
                    $pageviews = $pageviewsNode && $pageviewsNode->length > 0 
                        ? (int) preg_replace('/[^0-9]/', '', $pageviewsNode->item(0)->textContent) 
                        : 0;

                    if (!empty($date) && $date !== 'Date') {
                        $daily[$date] = [
                            'visitors' => $visitors,
                            'pageviews' => $pageviews,
                        ];
                    }
                }
            }
        }

        return $daily;
    }

    private function extractHourlyStats(DOMXPath $xpath): array
    {
        $hourly = [];
        
        $rows = $xpath->query("//table[contains(@class, 'hourly')]//tr | //div[@class='hourly-stats']//div[@class='row']");
        
        if ($rows !== false) {
            foreach ($rows as $row) {
                $hourNode = $xpath->query(".//td[1] | .//span[@class='hour']", $row);
                $visitorsNode = $xpath->query(".//td[2] | .//span[@class='visitors']", $row);
                $pageviewsNode = $xpath->query(".//td[3] | .//span[@class='pageviews']", $row);

                if ($hourNode && $hourNode->length > 0) {
                    $hour = trim($hourNode->item(0)->textContent);
                    $visitors = $visitorsNode && $visitorsNode->length > 0 
                        ? (int) preg_replace('/[^0-9]/', '', $visitorsNode->item(0)->textContent) 
                        : 0;
                    $pageviews = $pageviewsNode && $pageviewsNode->length > 0 
                        ? (int) preg_replace('/[^0-9]/', '', $pageviewsNode->item(0)->textContent) 
                        : 0;

                    if (!empty($hour) && $hour !== 'Hour') {
                        $hourly[$hour] = [
                            'visitors' => $visitors,
                            'pageviews' => $pageviews,
                        ];
                    }
                }
            }
        }

        return $hourly;
    }
}
