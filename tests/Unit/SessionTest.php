<?php

declare(strict_types=1);

namespace Histats\Tests\Unit;

use DateTime;
use Histats\Auth\Session;
use PHPUnit\Framework\TestCase;

class SessionTest extends TestCase
{
    public function testSessionNotExpired(): void
    {
        $session = new Session(
            sessionId: 'test123',
            cookies: [],
            createdAt: new DateTime(),
            expiresAt: new DateTime('+1 hour'),
            isValid: true
        );

        $this->assertFalse($session->isExpired());
    }

    public function testSessionExpired(): void
    {
        $session = new Session(
            sessionId: 'test123',
            cookies: [],
            createdAt: new DateTime('-2 hours'),
            expiresAt: new DateTime('-1 hour'),
            isValid: true
        );

        $this->assertTrue($session->isExpired());
    }
}
