<?php

namespace App\Services\WordPress;

class ParsedServicePage
{
    /**
     * @param  list<string>  $expectations
     * @param  list<string>  $features
     */
    public function __construct(
        public readonly ?string $description,
        public readonly array $expectations,
        public readonly array $features,
        public readonly ?ParsedImage $image,
    ) {}
}
