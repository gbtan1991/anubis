<?php

namespace App\Uptime;

use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;

class DnsResolver
{
    /** @return list<string> */
    public function addresses(string $host, int $timeoutMs): array
    {
        // Bound the blocking system resolver independently of the queue worker.
        $process = new Process([PHP_BINARY, '-r', <<<'PHP'
            $records = @dns_get_record($argv[1], DNS_A | DNS_AAAA);
            $addresses = [];
            foreach ($records ?: [] as $record) {
                $address = $record['ip'] ?? $record['ipv6'] ?? null;
                if (is_string($address)) {
                    $addresses[] = $address;
                }
            }
            echo json_encode($addresses);
            PHP, '--', $host.'.'], timeout: min(2000, $timeoutMs) / 1000);

        try {
            $process->mustRun();
        } catch (ExceptionInterface) {
            throw new ProbeFailure('dns_error');
        }

        $addresses = json_decode($process->getOutput(), true);

        return is_array($addresses) ? array_values(array_filter($addresses, is_string(...))) : [];
    }
}
