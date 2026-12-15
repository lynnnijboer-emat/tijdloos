<?php

use Illuminate\Support\Facades\Vite;

test('pages render without a vite manifest', function () {
    Vite::useBuildDirectory('build-that-does-not-exist');

    $this->get(route('home'))->assertOk();
});
