<?php

declare(strict_types=1);

namespace Histats\Tests\Unit;

use Histats\Config;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $config = new Config();

        $this->assertEquals(30, $config->timeout);
        $this->assertEquals(3, $config->retryAttempts);
        $this->assertEquals(1000, $config->retryDelay);
        $this->assertNull($config->cookieFile);
        $this->assertEquals('Histats-API-Wrapper/1.0', $config->userAgent);
    }

    public function testCustomValues(): void
    {
        $config = new Config(
            timeout: 60,
            retryAttempts: 5,
            retryDelay: 2000,
            cookieFile: '/tmp/cookies.txt',
            userAgent: 'Custom Agent'
        );

        $this->assertEquals(60, $config->timeout);
        $this->assertEquals(5, $config->retryAttempts);
        $this->assertEquals(2000, $config->retryDelay);
        $this->assertEquals('/tmp/cookies.txt', $config->cookieFile);
        $this->assertEquals('Custom Agent', $config->userAgent);
    }
}
