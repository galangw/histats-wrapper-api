<?php

declare(strict_types=1);

namespace Histats\Tests\Unit;

use Histats\Parser\StatsParser;
use PHPUnit\Framework\TestCase;

class StatsParserTest extends TestCase
{
    private StatsParser $parser;
    private string $fixturesPath;

    protected function setUp(): void
    {
        $this->parser = new StatsParser();
        $this->fixturesPath = __DIR__ . '/../Fixtures';
    }

    public function testParseSummaryPage(): void
    {
        $html = file_get_contents($this->fixturesPath . '/summary_page.html');
        $summary = $this->parser->parseSummaryPage($html);

        $this->assertEquals(15234, $summary->totalVisitors);
        $this->assertEquals(45678, $summary->totalPageViews);
        $this->assertEquals(456, $summary->uniqueVisitors); // First time visitors today
        $this->assertEquals(111, $summary->returningVisitors); // 567 - 456
        $this->assertEquals(567, $summary->todayVisitors);
        $this->assertEquals(1234, $summary->todayPageViews);
        $this->assertEquals(5, $summary->usersOnline);
        $this->assertEquals(150.0, $summary->avgTimeOnSite); // 2m 30s = 150 seconds
    }

    public function testParseTrafficPage(): void
    {
        $html = file_get_contents($this->fixturesPath . '/traffic_page.html');
        $traffic = $this->parser->parseTrafficPage($html);

        $this->assertArrayHasKey('2024-01-15', $traffic->daily);
        $this->assertEquals(1234, $traffic->daily['2024-01-15']['visitors']);
        $this->assertEquals(3456, $traffic->daily['2024-01-15']['pageviews']);
    }

    public function testParseOnlinePage(): void
    {
        $html = file_get_contents($this->fixturesPath . '/online_page.html');
        $online = $this->parser->parseOnlinePage($html);

        $this->assertEquals(3, $online->count);
        $this->assertCount(3, $online->visitors);
        
        $firstVisitor = $online->visitors[0];
        $this->assertEquals('192.168.1.1', $firstVisitor->ip);
        $this->assertEquals('United States', $firstVisitor->country);
        $this->assertEquals('Chrome 120', $firstVisitor->browser);
    }

    public function testParseSiteList(): void
    {
        $html = file_get_contents($this->fixturesPath . '/site_list.html');
        $sites = $this->parser->parseSiteList($html);

        $this->assertCount(2, $sites);
        $this->assertEquals(12345, $sites[0]->id);
        $this->assertEquals('example.com', $sites[0]->name);
        $this->assertEquals(150, $sites[0]->visitorsToday);
        $this->assertEquals(450, $sites[0]->pageViewsToday);
        $this->assertEquals(5000, $sites[0]->totalVisitors);
        $this->assertEquals(15000, $sites[0]->totalPageViews);
    }

    public function testParseEmptyOnlinePage(): void
    {
        $online = $this->parser->parseOnlinePage('');
        
        $this->assertEquals(0, $online->count);
        $this->assertEmpty($online->visitors);
    }
}
