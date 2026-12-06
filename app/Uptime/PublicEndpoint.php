<?php

namespace App\Uptime;

use GuzzleHttp\Psr7\Uri;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;

class PublicEndpoint
{
    public function __construct(private readonly DnsResolver $dns) {}

    public function parse(string $url): Uri
    {
        if (strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)
            || ! filter_var($url, FILTER_VALIDATE_URL)
            || parse_url($url, PHP_URL_USER) !== null
            || parse_url($url, PHP_URL_FRAGMENT) !== null) {
            throw new ProbeFailure('invalid_url');
        }

        $uri = new Uri($url);
        $host = trim($uri->getHost(), '[]');
        $port = $uri->getPort();

        if (! in_array($uri->getScheme(), ['http', 'https'], true)
            || ($port !== null && $port !== ($uri->getScheme() === 'https' ? 443 : 80))) {
            throw new ProbeFailure('invalid_url');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $this->assertPublic($host);

            return $uri;
        }

        if (! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || ! preg_match('/\.[a-z][a-z0-9-]*$/iD', $host)
            || Str::endsWith($host, ['.localhost', '.local', '.internal', '.test', '.invalid', '.onion'])) {
            throw new ProbeFailure('blocked_destination');
        }

        return $uri;
    }

    public function address(Uri $uri, int $timeoutMs): string
    {
        $host = trim($uri->getHost(), '[]');
        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : $this->dns->addresses($host, $timeoutMs);

        if ($addresses === []) {
            throw new ProbeFailure('dns_error');
        }

        foreach ($addresses as $address) {
            $this->assertPublic($address);
        }

        return $addresses[0];
    }

    private function assertPublic(string $address): void
    {
        if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)
            || IpUtils::checkIp($address, ['100.64.0.0/10', '192.0.0.0/24', '198.18.0.0/15', '224.0.0.0/3', '2001::/23', '2002::/16', '3fff::/20'])
            || (str_contains($address, ':') && ! IpUtils::checkIp($address, '2000::/3'))) {
            throw new ProbeFailure('blocked_destination');
        }
    }
}
