<?php

declare(strict_types=1);

// Quickstart example for the ipdata.info PHP SDK.
// Run: php examples/quickstart.php

require __DIR__ . '/../vendor/autoload.php';

use IPDataInfo\Client;
use IPDataInfo\IpDataException;

// Free tier — no API key needed. For higher limits + batch, get a free key
// at https://ipdata.info/register and pass it as the first constructor arg:
// new Client('YOUR_KEY')
$client = new Client();

try {
    $info = $client->lookup('8.8.8.8');
    printf(
        "%s is in %s, %s (ASN %d - %s)\n",
        $info['ip'],
        $info['city'] ?? 'unknown city',
        $info['country'] ?? 'unknown country',
        $info['asn'] ?? 0,
        $info['asn_org'] ?? 'unknown org'
    );

    $threat = $client->threatDomain('example.com');
    printf("example.com listed as a threat: %s\n", $threat['listed'] ? 'true' : 'false');
} catch (IpDataException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
