<?php

declare(strict_types=1);

namespace IPDataInfo;

/**
 * Thrown for any non-2xx API response, and for local transport failures
 * (in which case $status is 0). $message is taken from the API's
 * {"error": "..."} body when present, otherwise the raw response body.
 */
final class IpDataException extends \RuntimeException
{
    public function __construct(private readonly int $status, string $message)
    {
        parent::__construct(sprintf('ipdata: HTTP %d: %s', $status, $message));
    }

    public function getStatusCode(): int
    {
        return $this->status;
    }
}
