<?php

namespace App\Services\WordPress;

class ParsedProjectPage
{
    /**
     * @param  list<ParsedImage>  $images
     */
    public function __construct(
        public readonly ?string $content,
        public readonly array $images,
    ) {}
}
