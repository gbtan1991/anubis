<?php

use App\Uptime\CheckEndpoint;
use App\Uptime\DnsResolver;
use App\Uptime\HttpProbeTransport;
use App\Uptime\ProbeFailure;
use App\Uptime\PublicEndpoint;
use GuzzleHttp\Psr7\Uri;
use Tests\TestCase;

uses(TestCase::class);

test('uptime checks classify HTTP results and retry transient outcomes', function () {
    config(['uptime.attempts' => 2, 'uptime.degraded_ms' => 8000]);
    $dns = Mockery::mock(DnsResolver::class);
    $dns->shouldReceive('addresses')->with('example.com', Mockery::type('int'))->andReturn(['93.184.215.14']);
    $transport = Mockery::mock(HttpProbeTransport::class);
    $transport->shouldReceive('get')->times(3)
        ->andReturn(['code' => 503, 'location' => null], ['code' => 204, 'location' => null], ['code' => 404, 'location' => null]);
    $checker = new CheckEndpoint(new PublicEndpoint($dns), $transport);

    expect($checker->check('https://example.com/'))->toMatchArray(['status' => 'healthy', 'http_status' => 204])
        ->and($checker->check('https://example.com/'))->toMatchArray(['status' => 'down', 'http_status' => 404, 'reason' => 'unexpected_http_status']);
});

test('slow responses are degraded and exhausted timeouts are down', function () {
    config(['uptime.attempts' => 2, 'uptime.degraded_ms' => 1]);
    $dns = Mockery::mock(DnsResolver::class);
    $dns->shouldNotReceive('addresses');
    $transport = Mockery::mock(HttpProbeTransport::class);
    $transport->shouldReceive('get')->once()->andReturnUsing(function (): array {
        usleep(3000);

        return ['code' => 200, 'location' => null];
    });
    $transport->shouldReceive('get')->twice()->andThrow(new ProbeFailure('timeout'));
    $checker = new CheckEndpoint(new PublicEndpoint($dns), $transport);

    expect($checker->check('https://93.184.215.14/'))->toMatchArray(['status' => 'degraded', 'reason' => 'slow_response'])
        ->and($checker->check('https://93.184.215.14/'))->toMatchArray(['status' => 'down', 'reason' => 'timeout', 'http_status' => null]);
});

test('unsafe literal URLs are rejected before DNS or HTTP', function (string $url) {
    $dns = Mockery::mock(DnsResolver::class);
    $dns->shouldNotReceive('addresses');
    $transport = Mockery::mock(HttpProbeTransport::class);
    $transport->shouldNotReceive('get');

    expect((new CheckEndpoint(new PublicEndpoint($dns), $transport))->check($url)['status'])->toBe('down');
})->with([
    'http://localhost/', 'http://127.0.0.1/', 'http://10.1.2.3/', 'http://172.16.0.1/', 'http://192.168.0.1/',
    'http://169.254.169.254/', 'http://[::1]/', 'http://[fd00::1]/', 'http://[::ffff:127.0.0.1]/',
    'http://[fe80::1]/', 'http://100.100.100.200/', 'http://2130706433/', 'http://127.1/',
    'https://example.com:8080/', 'https://user@example.com/', 'file:///etc/hosts',
]);

test('all DNS answers are checked on each hop and only vetted addresses reach the transport', function () {
    $dns = Mockery::mock(DnsResolver::class);
    $dns->shouldReceive('addresses')->with('example.com', Mockery::type('int'))->once()->andReturn(['93.184.215.14']);
    $dns->shouldReceive('addresses')->with('cdn.example.com', Mockery::type('int'))->once()->andReturn(['93.184.215.15', 'fd00::1']);
    $transport = Mockery::mock(HttpProbeTransport::class);
    $transport->shouldReceive('get')->once()
        ->withArgs(fn (Uri $uri, string $address, int $ms) => $uri->getHost() === 'example.com' && $address === '93.184.215.14' && $ms <= 8000)
        ->andReturn(['code' => 302, 'location' => 'https://cdn.example.com/health']);
    $checker = new CheckEndpoint(new PublicEndpoint($dns), $transport);

    expect($checker->check('https://example.com/'))->toMatchArray(['status' => 'down', 'reason' => 'blocked_destination']);
});

test('relative redirects are bounded and same-host DNS is checked again', function () {
    $dns = Mockery::mock(DnsResolver::class);
    $dns->shouldReceive('addresses')->with('example.com', Mockery::type('int'))->times(4)->andReturn(['93.184.215.14']);
    $transport = Mockery::mock(HttpProbeTransport::class);
    $transport->shouldReceive('get')->times(4)->andReturn(['code' => 302, 'location' => '/again']);
    $checker = new CheckEndpoint(new PublicEndpoint($dns), $transport);

    expect($checker->check('https://example.com/')['reason'])->toBe('invalid_redirect');
});

test('HTTPS downgrades and oversized responses end the cycle without retry', function () {
    $dns = Mockery::mock(DnsResolver::class);
    $dns->shouldNotReceive('addresses');
    $transport = Mockery::mock(HttpProbeTransport::class);
    $transport->shouldReceive('get')->once()->andReturn(['code' => 302, 'location' => 'http://93.184.215.14/']);
    $transport->shouldReceive('get')->once()->andThrow(new ProbeFailure('response_too_large'));
    $checker = new CheckEndpoint(new PublicEndpoint($dns), $transport);

    expect($checker->check('https://93.184.215.14/')['reason'])->toBe('invalid_redirect')
        ->and($checker->check('https://93.184.215.14/')['reason'])->toBe('response_too_large');
});

test('only a verified HTTPS observation for the original host supplies the watched expiry', function () {
    $dns = Mockery::mock(DnsResolver::class);
    $dns->shouldReceive('addresses')->with('example.com', Mockery::type('int'))->twice()->andReturn(['93.184.215.14']);
    $dns->shouldReceive('addresses')->with('cdn.example.com', Mockery::type('int'))->once()->andReturn(['93.184.215.15']);
    $transport = Mockery::mock(HttpProbeTransport::class);
    $transport->shouldReceive('get')->times(3)->andReturn(
        ['code' => 302, 'location' => 'https://example.com/'],
        ['code' => 302, 'location' => 'https://cdn.example.com/health', 'ssl_expires_at' => 1800000000],
        ['code' => 200, 'location' => null, 'ssl_expires_at' => 1900000000],
    );

    expect((new CheckEndpoint(new PublicEndpoint($dns), $transport))->check('http://example.com/'))
        ->toMatchArray(['http_status' => 200, 'ssl_expires_at' => 1800000000]);
});

test('a retry that loses TLS metadata preserves the successful observation from the first attempt', function () {
    config(['uptime.attempts' => 2]);
    $dns = Mockery::mock(DnsResolver::class);
    $transport = Mockery::mock(HttpProbeTransport::class);
    $transport->shouldReceive('get')->once()->andReturn(['code' => 503, 'location' => null, 'ssl_expires_at' => 1800000000]);
    $transport->shouldReceive('get')->once()->andThrow(new ProbeFailure('timeout'));

    expect((new CheckEndpoint(new PublicEndpoint($dns), $transport))->check('https://93.184.215.14/'))
        ->toMatchArray(['reason' => 'timeout', 'ssl_expires_at' => 1800000000]);
});
