<?php

declare(strict_types=1);

namespace IPDataInfo\Tests;

use IPDataInfo\HttpTransport;

/**
 * Test double that returns a canned response and records the last request
 * made against it, so tests never hit the network.
 */
final class StubTransport implements HttpTransport
{
    /** @var array{method: string, url: string, headers: array<string, string>, body: ?string}|null */
    public ?array $lastRequest = null;

    public function __construct(private readonly int $status, private readonly string $body)
    {
    }

    /**
     * @param array<string, string> $headers
     * @return array{status: int, body: string}
     */
    public function request(string $method, string $url, array $headers, ?string $body): array
    {
        $this->lastRequest = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];

        return ['status' => $this->status, 'body' => $this->body];
    }
}
