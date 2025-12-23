<?php

declare(strict_types=1);

namespace Histats\Parser\Extractors;

use DOMDocument;
use DOMXPath;
use Histats\Model\Site;

class SiteListExtractor
{
    /**
     * @return Site[]
     */
    public function extract(string $html): array
    {
        if (empty(trim($html))) {
            return [];
        }

        $dom = new DOMDocument();
        @$dom->loadHTML($html, LIBXML_NOERROR);
        $xpath = new DOMXPath($dom);

        $sites = [];
        
        // Pattern: Find links with /viewstats/?act=2&sid=XXXXXX
        $links = $xpath->query("//a[contains(@href, 'act=2&sid=')]");
        
        if ($links !== false && $links->length > 0) {
            $processedIds = [];
            
            foreach ($links as $link) {
                $href = $link->getAttribute('href');
                
                // Extract site ID from URL
                if (preg_match('/sid=(\d+)/', $href, $matches)) {
                    $id = (int) $matches[1];
                    
                    // Skip duplicates
                    if (in_array($id, $processedIds)) {
                        continue;
                    }
                    $processedIds[] = $id;
                    
                    $name = trim($link->textContent);
                    
                    // Skip empty names or non-domain names
                    if (empty($name) || strlen($name) < 3) {
                        continue;
                    }
                    
                    // Try to find stats in parent/sibling elements
                    $stats = $this->extractSiteStats($link, $xpath);
                    
                    $sites[] = new Site(
                        id: $id,
                        name: $name,
                        url: 'http://' . rtrim($name, '/'),
                        counterId: $id,
                        visitorsToday: $stats['visitorsToday'] ?? 0,
                        pageViewsToday: $stats['pageViewsToday'] ?? 0,
                        totalVisitors: $stats['totalVisitors'] ?? 0,
                        totalPageViews: $stats['totalPageViews'] ?? 0,
                        usersOnline: $stats['usersOnline'] ?? 0
                    );
                }
            }
        }

        return $sites;
    }

    private function extractSiteStats(\DOMNode $link, DOMXPath $xpath): array
    {
        $stats = [
            'visitorsToday' => 0,
            'pageViewsToday' => 0,
            'totalVisitors' => 0,
            'totalPageViews' => 0,
            'usersOnline' => 0,
        ];

        // Navigate up to find the row/container with stats
        $parent = $link->parentNode;
        $searchNode = $parent;
        
        // Go up a few levels to find the stats container
        for ($i = 0; $i < 5 && $searchNode !== null; $i++) {
            $text = $searchNode->textContent ?? '';
            
            if (str_contains($text, 'visitors today') || str_contains($text, 'Total visitors')) {
                // Extract stats from text
                if (preg_match('/visitors today\s*:\s*([\d,]+|-)/i', $text, $m)) {
                    $stats['visitorsToday'] = $this->parseNumber($m[1]);
                }
                if (preg_match('/Page views today\s*:\s*([\d,]+|-)/i', $text, $m)) {
                    $stats['pageViewsToday'] = $this->parseNumber($m[1]);
                }
                if (preg_match('/Total visitors\s*:\s*([\d,]+|-)/i', $text, $m)) {
                    $stats['totalVisitors'] = $this->parseNumber($m[1]);
                }
                if (preg_match('/Total page views\s*:\s*([\d,]+|-)/i', $text, $m)) {
                    $stats['totalPageViews'] = $this->parseNumber($m[1]);
                }
                if (preg_match('/Users online\s*:\s*([\d,]+|-)/i', $text, $m)) {
                    $stats['usersOnline'] = $this->parseNumber($m[1]);
                }
                break;
            }
            
            $searchNode = $searchNode->parentNode;
        }

        return $stats;
    }

    private function parseNumber(string $value): int
    {
        if ($value === '-' || empty($value)) {
            return 0;
        }
        return (int) str_replace(',', '', $value);
    }
}
