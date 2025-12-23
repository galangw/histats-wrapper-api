<?php

declare(strict_types=1);

namespace Histats\Parser\Extractors;

use DateTime;
use DOMDocument;
use DOMXPath;
use Histats\Exception\ParseException;
use Histats\Model\OnlineVisitors;
use Histats\Model\Visitor;

class OnlineExtractor
{
    public function extract(string $html): OnlineVisitors
    {
        if (empty(trim($html))) {
            return new OnlineVisitors(0, [], new DateTime());
        }

        $dom = new DOMDocument();
        @$dom->loadHTML($html, LIBXML_NOERROR);
        $xpath = new DOMXPath($dom);

        $visitors = $this->extractVisitors($xpath);
        $count = $this->extractCount($xpath, count($visitors));

        return new OnlineVisitors(
            count: $count,
            visitors: $visitors,
            timestamp: new DateTime()
        );
    }

    private function extractCount(DOMXPath $xpath, int $fallback): int
    {
        $countNode = $xpath->query("//span[@class='online-count'] | //div[@id='online-count'] | //td[contains(text(), 'Online')]/following-sibling::td");
        
        if ($countNode !== false && $countNode->length > 0) {
            $text = trim($countNode->item(0)->textContent);
            $count = (int) preg_replace('/[^0-9]/', '', $text);
            return $count > 0 ? $count : $fallback;
        }

        return $fallback;
    }

    /**
     * @return Visitor[]
     */
    private function extractVisitors(DOMXPath $xpath): array
    {
        $visitors = [];
        
        $rows = $xpath->query("//table[contains(@class, 'online')]//tr | //div[@class='visitor-row']");
        
        if ($rows !== false) {
            foreach ($rows as $row) {
                $visitor = $this->extractVisitorFromRow($row, $xpath);
                if ($visitor !== null) {
                    $visitors[] = $visitor;
                }
            }
        }

        return $visitors;
    }

    private function extractVisitorFromRow(\DOMNode $row, DOMXPath $xpath): ?Visitor
    {
        $ipNode = $xpath->query(".//td[@class='ip'] | .//span[@class='ip']", $row);
        $countryNode = $xpath->query(".//td[@class='country'] | .//span[@class='country'] | .//img[@class='flag']/@title", $row);
        $cityNode = $xpath->query(".//td[@class='city'] | .//span[@class='city']", $row);
        $browserNode = $xpath->query(".//td[@class='browser'] | .//span[@class='browser']", $row);
        $osNode = $xpath->query(".//td[@class='os'] | .//span[@class='os']", $row);
        $pageNode = $xpath->query(".//td[@class='page'] | .//span[@class='current-page'] | .//a", $row);

        $ip = $ipNode && $ipNode->length > 0 ? trim($ipNode->item(0)->textContent) : '';
        $country = $countryNode && $countryNode->length > 0 ? trim($countryNode->item(0)->textContent) : '';
        $city = $cityNode && $cityNode->length > 0 ? trim($cityNode->item(0)->textContent) : '';
        $browser = $browserNode && $browserNode->length > 0 ? trim($browserNode->item(0)->textContent) : '';
        $os = $osNode && $osNode->length > 0 ? trim($osNode->item(0)->textContent) : '';
        $currentPage = $pageNode && $pageNode->length > 0 ? trim($pageNode->item(0)->textContent) : '';

        // Skip header rows or empty rows
        if (empty($country) && empty($browser) && empty($currentPage)) {
            return null;
        }

        return new Visitor(
            ip: $ip,
            country: $country,
            city: $city,
            browser: $browser,
            os: $os,
            currentPage: $currentPage,
            lastActivity: new DateTime()
        );
    }
}
