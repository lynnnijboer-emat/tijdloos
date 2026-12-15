<?php

test('the page turns on reveal animations before the first paint unless reduced motion is preferred', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();

    expect($html)
        ->toContain("html.classList.add('reveal-enabled')")
        ->toContain("matchMedia('(prefers-reduced-motion: reduce)').matches")
        ->toContain("hasAttribute('data-reveal-ready')");

    $scriptPosition = strpos($html, "html.classList.add('reveal-enabled')");

    expect($scriptPosition)->toBeLessThan(strpos($html, '<body'));
});
