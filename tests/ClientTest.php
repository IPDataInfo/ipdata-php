<?php

declare(strict_types=1);

namespace IPDataInfo\Tests;

use IPDataInfo\Client;
use IPDataInfo\IpDataException;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    public function testLookupParsesResponse(): void
    {
        $stub = new StubTransport(200, json_encode([
            'ip' => '8.8.8.8',
            'success' => true,
            'type' => 'IPv4',
            'country' => 'United States',
            'country_code' => 'US',
            'asn' => 15169,
            'security' => ['tor' => false, 'proxy' => false],
        ], JSON_THROW_ON_ERROR));

        $client = new Client(transport: $stub);
        $info = $client->lookup('8.8.8.8');

        self::assertSame('US', $info['country_code']);
        self::assertSame(15169, $info['asn']);
        self::assertIsArray($info['security']);
        self::assertSame('GET', $stub->lastRequest['method']);
        self::assertSame('https://ipdata.info/json/8.8.8.8', $stub->lastRequest['url']);
        self::assertArrayNotHasKey('X-Api-Key', $stub->lastRequest['headers']);
    }

    public function testLookupWithEmptyIpHitsCallerRoute(): void
    {
        $stub = new StubTransport(200, json_encode(['ip' => '1.2.3.4', 'success' => true], JSON_THROW_ON_ERROR));
        $client = new Client(transport: $stub);
        $client->lookup();

        self::assertSame('https://ipdata.info/json/', $stub->lastRequest['url']);
    }

    public function testErrorResponseThrowsIpDataException(): void
    {
        $stub = new StubTransport(403, json_encode(['error' => 'batch lookup requires a paid tier API key'], JSON_THROW_ON_ERROR));
        $client = new Client('some-key', transport: $stub);

        try {
            $client->batch(['8.8.8.8']);
            self::fail('expected IpDataException');
        } catch (IpDataException $e) {
            self::assertSame(403, $e->getStatusCode());
            self::assertStringContainsString('batch lookup requires a paid tier API key', $e->getMessage());
        }
    }

    public function testApiKeySwitchesToProHostAndSendsHeader(): void
    {
        $stub = new StubTransport(200, json_encode(['ip' => '8.8.8.8'], JSON_THROW_ON_ERROR));
        $client = new Client('secret-key', transport: $stub);
        $client->lookup('8.8.8.8');

        self::assertStringStartsWith('https://pro.ipdata.info', $stub->lastRequest['url']);
        self::assertSame('secret-key', $stub->lastRequest['headers']['X-Api-Key']);
    }

    public function testExplicitBaseUrlOverridesProDefault(): void
    {
        $stub = new StubTransport(200, json_encode(['ip' => '8.8.8.8'], JSON_THROW_ON_ERROR));
        $client = new Client('secret-key', 'https://ipdata.info', transport: $stub);
        $client->lookup('8.8.8.8');

        self::assertStringStartsWith('https://ipdata.info', $stub->lastRequest['url']);
    }

    public function testUserAgentHeaderIsSent(): void
    {
        $stub = new StubTransport(200, json_encode(['ip' => '8.8.8.8'], JSON_THROW_ON_ERROR));
        $client = new Client(transport: $stub);
        $client->lookup('8.8.8.8');

        self::assertStringStartsWith('ipdatainfo-php/', $stub->lastRequest['headers']['User-Agent']);
    }

    public function testThreatDomainParsesListedMatch(): void
    {
        $stub = new StubTransport(200, json_encode([
            'value' => 'evil.example',
            'ioc_type' => 'domain',
            'listed' => true,
            'threat_type' => 'malware',
            'sources' => ['urlhaus'],
            'confidence' => 75,
        ], JSON_THROW_ON_ERROR));

        $client = new Client(transport: $stub);
        $match = $client->threatDomain('evil.example');

        self::assertTrue($match['listed']);
        self::assertSame('malware', $match['threat_type']);
    }
}
