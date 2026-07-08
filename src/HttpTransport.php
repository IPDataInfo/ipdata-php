<?php

declare(strict_types=1);

namespace IPDataInfo;

/**
 * Abstraction over the HTTP layer used by Client. Implementations only need
 * to perform the request and return the raw status + body — Client handles
 * JSON decoding, error mapping, and headers.
 *
 * Injecting a stub implementation in tests avoids any real network calls.
 */
interface HttpTransport
{
    /**
     * @param array<string, string> $headers
     * @return array{status: int, body: string}
     */
    public function request(string $method, string $url, array $headers, ?string $body): array;
}
