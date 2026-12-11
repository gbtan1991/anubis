<?php

namespace App\Uptime;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use InvalidArgumentException;

class CheckEndpoint
{
    public function __construct(
        private readonly PublicEndpoint $destinations,
        private readonly HttpProbeTransport $transport,
    ) {}

    /** @return array{status: string, http_status: ?int, response_ms: int, reason: ?string, ssl_expires_at?: int} */
    public function check(string $endpoint): array
    {
        $attempts = (int) config('uptime.attempts');
        $certificate = [];

        for ($attempt = 1; ; $attempt++) {
            $result = $this->attempt($endpoint);
            if (isset($result['ssl_expires_at'])) {
                $certificate = ['ssl_expires_at' => $result['ssl_expires_at']];
            }

            if ($attempt >= $attempts || ! in_array($result['reason'], ['timeout', 'transport_error', 'dns_error', 'http_server_error'], true)) {
                return $result + $certificate;
            }
        }
    }

    /** @return array{status: string, http_status: ?int, response_ms: int, reason: ?string, ssl_expires_at?: int} */
    private function attempt(string $endpoint): array
    {
        $start = hrtime(true);
        $code = null;
        $certificate = [];

        try {
            $uri = $this->destinations->parse($endpoint);
            $host = $uri->getHost();

            for ($hop = 0; ; $hop++) {
                $address = $this->destinations->address($uri, $this->remaining($start));
                $response = $this->transport->get($uri, $address, $this->remaining($start));
                if ($uri->getScheme() === 'https' && $uri->getHost() === $host && isset($response['ssl_expires_at'])) {
                    $certificate = ['ssl_expires_at' => $response['ssl_expires_at']];
                }
                $code = $response['code'];
                if (! in_array($code, [301, 302, 303, 307, 308], true)) {
                    break;
                }

                $location = $response['location'];
                if ($location === null || $location === '' || $hop >= 3 || preg_match('/[\x00-\x20\x7f\\\\]/', $location)) {
                    throw new ProbeFailure('invalid_redirect');
                }

                $next = $this->destinations->parse((string) UriResolver::resolve($uri, new Uri($location))->withFragment(''));
                if ($uri->getScheme() === 'https' && $next->getScheme() !== 'https') {
                    throw new ProbeFailure('invalid_redirect');
                }
                $uri = $next;
            }
        } catch (ProbeFailure|InvalidArgumentException $failure) {
            return [
                'status' => 'down',
                'http_status' => $code,
                'response_ms' => $this->elapsed($start),
                'reason' => $failure instanceof ProbeFailure ? $failure->getMessage() : 'invalid_url',
            ] + $certificate;
        }

        $elapsed = $this->elapsed($start);
        $status = match (true) {
            $code < 200 || $code >= 300 => 'down',
            $elapsed >= (int) config('uptime.degraded_ms') => 'degraded',
            default => 'healthy',
        };

        return [
            'status' => $status,
            'http_status' => $code,
            'response_ms' => $elapsed,
            'reason' => match ($status) {
                'down' => $code >= 500 ? 'http_server_error' : 'unexpected_http_status',
                'degraded' => 'slow_response',
                default => null,
            },
        ] + $certificate;
    }

    private function remaining(int|float $start): int
    {
        $remaining = 8000 - $this->elapsed($start);
        if ($remaining <= 0) {
            throw new ProbeFailure('timeout');
        }

        return $remaining;
    }

    private function elapsed(int|float $start): int
    {
        return (int) ((hrtime(true) - $start) / 1_000_000);
    }
}
