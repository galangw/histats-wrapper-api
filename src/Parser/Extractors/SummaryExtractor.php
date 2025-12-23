<?php

declare(strict_types=1);

namespace Histats\Parser\Extractors;

use DOMDocument;
use DOMXPath;
use Histats\Exception\ParseException;
use Histats\Model\DateRange;
use Histats\Model\Summary;

class SummaryExtractor
{
    public function extract(string $html): Summary
    {
        if (empty(trim($html))) {
            throw new ParseException('Empty HTML content');
        }

        // Extract stats using regex patterns (more reliable for this HTML structure)
        
        // Total page views - from font with id="UPD_tot_h" and value attribute
        $totalPageViews = $this->extractById($html, 'UPD_tot_h');
        
        // Total visitors - from font with id="UPD_tot_v" and value attribute
        $totalVisitors = $this->extractById($html, 'UPD_tot_v');
        
        // Today page views - from font with id="UPD_tod_h"
        $todayPageViews = $this->extractById($html, 'UPD_tod_h');
        
        // Today visitors - from font with id="UPD_tod_v"
        $todayVisitors = $this->extractById($html, 'UPD_tod_v');
        
        // First time visitors today - from font with id="UPD_tod_nv"
        $firstTimeVisitors = $this->extractById($html, 'UPD_tod_nv');
        
        // Users online - from font with id="UPD_cur_online"
        $usersOnline = $this->extractById($html, 'UPD_cur_online');
        
        // Page views per visit - extract from text
        $pageViewsPerVisit = $this->extractPageViewsPerVisit($html);
        
        // Average visit length
        $avgVisitLength = $this->extractAvgVisitLength($html);

        return new Summary(
            totalVisitors: $totalVisitors,
            totalPageViews: $totalPageViews,
            uniqueVisitors: $firstTimeVisitors,
            returningVisitors: max(0, $todayVisitors - $firstTimeVisitors),
            bounceRate: 0.0, // Not directly available
            avgTimeOnSite: $avgVisitLength,
            period: DateRange::today(),
            todayVisitors: $todayVisitors,
            todayPageViews: $todayPageViews,
            usersOnline: $usersOnline,
            pageViewsPerVisit: $pageViewsPerVisit
        );
    }

    /**
     * Extract value from font element with specific ID.
     * Looks for value attribute first, then text content.
     */
    private function extractById(string $html, string $id): int
    {
        // Try to get value attribute first (more accurate)
        if (preg_match('/id="' . preg_quote($id, '/') . '"[^>]*value="(\d+)"/', $html, $matches)) {
            return (int) $matches[1];
        }
        
        // Fallback to text content
        if (preg_match('/id="' . preg_quote($id, '/') . '"[^>]*>([^<]+)</', $html, $matches)) {
            return $this->parseNumber($matches[1]);
        }
        
        return 0;
    }

    private function extractPageViewsPerVisit(string $html): float
    {
        // Look for "Page views per visit" followed by a number
        if (preg_match('/Page views per visit<\/font>.*?<font[^>]*>([\d.,]+)<\/font>/si', $html, $matches)) {
            return (float) str_replace(',', '', $matches[1]);
        }
        
        // Alternative: look in General stats section
        if (preg_match('/Page views per visit.*?<font[^>]*class="[^"]*Cblue[^"]*"[^>]*>([\d.,]+)<\/font>/si', $html, $matches)) {
            return (float) str_replace(',', '', $matches[1]);
        }
        
        return 0.0;
    }

    private function extractAvgVisitLength(string $html): float
    {
        // Pattern: "1m 9s" followed by "Average visit length"
        if (preg_match('/<font[^>]*>((\d+)m\s*(\d+)s)<\/font>.*?Average visit length/si', $html, $matches)) {
            return (int) $matches[2] * 60 + (int) $matches[3];
        }
        
        // Alternative pattern
        if (preg_match('/(\d+)m\s*(\d+)s.*?Average visit length/si', $html, $matches)) {
            return (int) $matches[1] * 60 + (int) $matches[2];
        }

        return 0.0;
    }

    private function parseNumber(string $value): int
    {
        $value = preg_replace('/[^0-9]/', '', $value);
        return (int) $value;
    }
}
