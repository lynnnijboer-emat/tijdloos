<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * Send a raw request, keeping the trailing slash and the given host and server headers.
 *
 * @param  array<string, string>  $server
 */
function requestWithHeaders(string $url, array $server = []): TestResponse
{
    $request = Request::create($url, 'GET', server: $server);

    return TestResponse::fromBaseResponse(app(Kernel::class)->handle($request), $request);
}

test('a forged forwarded host does not end up in the trailing slash redirect', function (?string $trustedProxies) {
    config(['trustedproxy.proxies' => $trustedProxies]);

    requestWithHeaders('http://localhost/portfolio/', [
        'REMOTE_ADDR' => '10.0.0.1',
        'HTTP_X_FORWARDED_HOST' => 'evil.example',
        'HTTP_X_FORWARDED_PROTO' => 'https',
    ])
        ->assertStatus(301)
        ->assertHeader('Location', '/portfolio');
})->with([
    'no trusted proxies' => [null],
    'request comes from a trusted proxy' => ['10.0.0.1'],
]);

test('a forged host header does not end up in the trailing slash redirect', function () {
    requestWithHeaders('http://evil.example/contact/?ref=x')
        ->assertStatus(301)
        ->assertHeader('Location', '/contact?ref=x');
});

test('outside local and testing a request for a foreign host is rejected', function () {
    app()['env'] = 'production';
    config(['app.url' => 'https://tijdloos.test']);

    requestWithHeaders('http://evil.example/portfolio/')->assertBadRequest();
    requestWithHeaders('https://www.tijdloos.test/portfolio/')
        ->assertStatus(301)
        ->assertHeader('Location', '/portfolio');
});
