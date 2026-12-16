<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;

abstract class TestCase extends BaseTestCase
{
    /**
     * Run tests without a Vite manifest, so they never depend on a prior `npm run build`.
     *
     * Symfony keeps trusted hosts and proxies in static properties. A test that runs outside the
     * testing environment would otherwise leave them set for every test after it.
     */
    protected function setUp(): void
    {
        Request::setTrustedHosts([]);
        Request::setTrustedProxies([], -1);

        parent::setUp();

        $this->withoutVite();
    }
}
