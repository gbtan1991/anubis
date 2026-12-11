<?php

namespace App\Uptime;

use CurlHandle;
use GuzzleHttp\Psr7\Uri;

class HttpProbeTransport
{
    /** @return array{code: int, location: ?string, ssl_expires_at?: int} */
    public function get(Uri $uri, string $address, int $timeoutMs): array
    {
        $handle = curl_init((string) $uri);
        if ($handle === false) {
            throw new ProbeFailure('transport_error');
        }

        $host = trim($uri->getHost(), '[]');
        $port = $uri->getScheme() === 'https' ? 443 : 80;
        $location = null;
        $headerBytes = 0;
        $bodyBytes = 0;
        $tooLarge = false;

        $configured = curl_setopt_array($handle, [
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_PROXY => '',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => min(2000, $timeoutMs),
            CURLOPT_NOSIGNAL => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CERTINFO => $uri->getScheme() === 'https',
            CURLOPT_USERAGENT => 'Anubis Uptime',
            CURLOPT_RESOLVE => filter_var($host, FILTER_VALIDATE_IP) ? [] : [
                $host.':'.$port.':'.(str_contains($address, ':') ? '['.$address.']' : $address),
            ],
            CURLOPT_HEADERFUNCTION => function (CurlHandle $handle, string $line) use (&$headerBytes, &$location, &$tooLarge): int {
                $headerBytes += strlen($line);
                if ($headerBytes > 16384) {
                    $tooLarge = true;

                    return 0;
                }
                if (str_starts_with($line, 'HTTP/')) {
                    $location = null;
                } elseif (strncasecmp($line, 'Location:', 9) === 0) {
                    $location = trim(substr($line, 9), " \t\r\n");
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function (CurlHandle $handle, string $chunk) use (&$bodyBytes, &$tooLarge): int {
                $bodyBytes += strlen($chunk);
                if ($bodyBytes > 65536) {
                    $tooLarge = true;

                    return 0;
                }

                return strlen($chunk);
            },
        ]);

        try {
            if (! $configured) {
                throw new ProbeFailure('transport_error');
            }

            if (curl_exec($handle) === false) {
                throw new ProbeFailure(match (true) {
                    $tooLarge => 'response_too_large',
                    curl_errno($handle) === CURLE_OPERATION_TIMEDOUT => 'timeout',
                    default => 'transport_error',
                });
            }

            $response = ['code' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE), 'location' => $location];
            if ($uri->getScheme() === 'https') {
                $expiresAt = PeerCertificate::expiresAt(curl_getinfo($handle, CURLINFO_CERTINFO));
                if ($expiresAt !== null) {
                    $response['ssl_expires_at'] = $expiresAt;
                }
            }

            return $response;
        } finally {
            curl_close($handle);
        }
    }
}
