<?php

namespace App\Uptime;

class PeerCertificate
{
    public static function expiresAt(mixed $chain): ?int
    {
        $pem = $chain[0]['Cert'] ?? null;
        if (! is_string($pem)) {
            return null;
        }

        $certificate = @openssl_x509_parse($pem);
        $expiresAt = $certificate['validTo_time_t'] ?? null;

        return is_int($expiresAt) ? $expiresAt : null;
    }
}
