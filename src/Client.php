<?php

declare(strict_types=1);

namespace IPDataInfo;

/**
 * Official PHP client for the ipdata.info IP geolocation, ASN, and
 * threat-intelligence API. See https://ipdata.info/docs for full schemas.
 *
 * All lookup methods return associative arrays decoded from the API's JSON
 * response. The API omits null/empty fields, so callers should treat every
 * key as optional.
 */
final class Client
{
    /** Free tier host (50 req/min, no key). */
    public const DEFAULT_BASE_URL = 'https://ipdata.info';

    /** Paid tier host, used automatically when an API key is set. */
    public const PRO_BASE_URL = 'https://pro.ipdata.info';

    private const VERSION = '0.1.0';

    private readonly string $baseUrl;
    private readonly HttpTransport $transport;

    public function __construct(
        private readonly ?string $apiKey = null,
        ?string $baseUrl = null,
        float $timeout = 10.0,
        ?HttpTransport $transport = null,
    ) {
        if ($baseUrl !== null) {
            $this->baseUrl = rtrim($baseUrl, '/');
        } else {
            $this->baseUrl = $this->apiKey !== null && $this->apiKey !== ''
                ? self::PRO_BASE_URL
                : self::DEFAULT_BASE_URL;
        }

        $this->transport = $transport ?? new CurlTransport($timeout);
    }

    /**
     * Returns the full record for $ip. Pass an empty string (default) for
     * the caller's own IP.
     *
     * @return array<string, mixed>
     */
    public function lookup(string $ip = ''): array
    {
        return $this->get('/json/' . rawurlencode($ip));
    }

    /**
     * Returns the compact geo subset for $ip.
     *
     * @return array<string, mixed>
     */
    public function geo(string $ip): array
    {
        return $this->get('/api/v1/' . rawurlencode($ip) . '/geo');
    }

    /**
     * Returns the compact ASN subset for $ip.
     *
     * @return array<string, mixed>
     */
    public function asn(string $ip): array
    {
        return $this->get('/api/v1/' . rawurlencode($ip) . '/asn');
    }

    /**
     * Looks up many IPs at once. Requires a paid tier API key.
     *
     * @param string[] $ips
     * @return array<int, array<string, mixed>>
     */
    public function batch(array $ips): array
    {
        $body = json_encode(array_values($ips), JSON_THROW_ON_ERROR);

        return $this->request('POST', '/api/v1/batch', $body);
    }

    /**
     * Returns the detailed ASN record (prefixes, peering).
     *
     * @return array<string, mixed>
     */
    public function asnDetail(int $number): array
    {
        return $this->get('/api/v1/asn/' . $number);
    }

    /**
     * Returns the ASN whois history.
     *
     * @return array<string, mixed>
     */
    public function asnWhoisHistory(int $number): array
    {
        return $this->get('/api/v1/asn/' . $number . '/whois-history');
    }

    /**
     * Returns the ASN change feed.
     *
     * @return array<string, mixed>
     */
    public function asnChanges(): array
    {
        return $this->get('/api/v1/asn-changes');
    }

    /**
     * Looks up a domain in the threat-intel store.
     *
     * @return array<string, mixed>
     */
    public function threatDomain(string $domain): array
    {
        return $this->get('/api/v1/threat/domain/' . rawurlencode($domain));
    }

    /**
     * Looks up a file hash (md5/sha1/sha256).
     *
     * @return array<string, mixed>
     */
    public function threatHash(string $hash): array
    {
        return $this->get('/api/v1/threat/hash/' . rawurlencode($hash));
    }

    /**
     * Looks up a URL (server falls back to its domain on a miss).
     *
     * @return array<string, mixed>
     */
    public function threatUrl(string $url): array
    {
        return $this->get('/api/v1/threat/url?u=' . rawurlencode($url));
    }

    /**
     * @return array<string, mixed>
     */
    private function get(string $path): array
    {
        return $this->request('GET', $path, null);
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?string $body): array
    {
        $headers = [
            'User-Agent' => 'ipdatainfo-php/' . self::VERSION,
            'Accept' => 'application/json',
        ];
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
        }
        if ($this->apiKey !== null && $this->apiKey !== '') {
            $headers['X-Api-Key'] = $this->apiKey;
        }

        $response = $this->transport->request($method, $this->baseUrl . $path, $headers, $body);

        if ($response['status'] < 200 || $response['status'] >= 300) {
            throw new IpDataException($response['status'], self::extractErrorMessage($response['body']));
        }

        try {
            $decoded = json_decode($response['body'], true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new IpDataException($response['status'], 'ipdata: failed to decode response: ' . $e->getMessage());
        }

        return is_array($decoded) ? $decoded : ['value' => $decoded];
    }

    private static function extractErrorMessage(string $body): string
    {
        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $body;
        }

        if (is_array($decoded) && isset($decoded['error']) && is_string($decoded['error'])) {
            return $decoded['error'];
        }

        return $body;
    }
}
