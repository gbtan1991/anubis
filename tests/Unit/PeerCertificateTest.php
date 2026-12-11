<?php

use App\Uptime\PeerCertificate;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

test('missing and malformed leaf metadata has no expiry', function () {
    expect(PeerCertificate::expiresAt(false))->toBeNull()
        ->and(PeerCertificate::expiresAt([]))->toBeNull()
        ->and(PeerCertificate::expiresAt([['Cert' => 'not a certificate']]))->toBeNull();
});

test('the cURL transport reads the leaf expiry from a verified TLS connection', function () {
    $files = new Filesystem;
    $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'anubis-tls-'.bin2hex(random_bytes(8));
    $files->makeDirectory($directory);
    $server = null;

    try {
        $config = $directory.DIRECTORY_SEPARATOR.'openssl.cnf';
        $root = $directory.DIRECTORY_SEPARATOR.'cert.pem';
        $keyFile = $directory.DIRECTORY_SEPARATOR.'key.pem';
        $files->put($config, <<<'OPENSSL'
            [req]
            distinguished_name = dn
            [dn]
            [certificate]
            basicConstraints = critical,CA:TRUE
            subjectAltName = IP:127.0.0.1
            OPENSSL);
        $options = ['config' => $config, 'private_key_bits' => 2048, 'digest_alg' => 'sha256'];
        $key = openssl_pkey_new($options);
        $request = openssl_csr_new(['commonName' => '127.0.0.1'], $key, $options);
        $certificate = openssl_csr_sign($request, null, $key, 3, $options + ['x509_extensions' => 'certificate']);
        expect(openssl_pkey_export_to_file($key, $keyFile, null, $options))->toBeTrue()
            ->and(openssl_x509_export_to_file($certificate, $root))->toBeTrue();

        $expiry = openssl_x509_parse($certificate)['validTo_time_t'];
        expect(PeerCertificate::expiresAt([['Cert' => $files->get($root)], ['Cert' => 'unread chain entry']]))->toBe($expiry);

        $server = new Process([PHP_BINARY, '-r', <<<'PHP'
            $context = stream_context_create(['ssl' => ['local_cert' => $argv[1], 'local_pk' => $argv[2]]]);
            $server = stream_socket_server('tls://127.0.0.1:0', context: $context);
            echo stream_socket_get_name($server, false), PHP_EOL;
            $client = stream_socket_accept($server, 10);
            stream_set_timeout($client, 3);
            while (($line = fgets($client)) !== false && trim($line) !== '') {
            }
            fwrite($client, "HTTP/1.1 204 No Content\r\nConnection: close\r\n\r\n");
            fclose($client);
            PHP, '--', $root, $keyFile], timeout: 12);
        $server->start();
        expect($server->waitUntil(fn (string $type, string $output): bool => $type === Process::OUT && str_contains($output, "\n")))->toBeTrue();

        $client = new Process([PHP_BINARY, '-d', 'curl.cainfo='.$root, '-r', <<<'PHP'
            require 'vendor/autoload.php';
            $transport = new App\Uptime\HttpProbeTransport;
            echo json_encode($transport->get(new GuzzleHttp\Psr7\Uri('https://'.$argv[1]), '127.0.0.1', 4000), JSON_THROW_ON_ERROR);
            PHP, '--', trim($server->getOutput())], timeout: 10);
        $client->mustRun();
        $server->wait();

        expect(json_decode($client->getOutput(), true, flags: JSON_THROW_ON_ERROR))
            ->toMatchArray(['code' => 204, 'ssl_expires_at' => $expiry]);
    } finally {
        $server?->stop();
        $files->deleteDirectory($directory);
    }
});
