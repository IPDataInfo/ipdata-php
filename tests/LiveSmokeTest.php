<?php

declare(strict_types=1);

namespace IPDataInfo\Tests;

use IPDataInfo\Client;
use PHPUnit\Framework\TestCase;

/**
 * Hits the real free-tier endpoint. Skipped unless IPDATA_LIVE is set, so the
 * regular test suite never depends on network access.
 */
final class LiveSmokeTest extends TestCase
{
    public function testLiveLookup(): void
    {
        if (getenv('IPDATA_LIVE') === false || getenv('IPDATA_LIVE') === '') {
            self::markTestSkipped('set IPDATA_LIVE=1 to run the live smoke test');
        }

        $client = new Client();
        $info = $client->lookup('8.8.8.8');

        self::assertSame('8.8.8.8', $info['ip']);
        self::assertTrue($info['success']);
    }
}
