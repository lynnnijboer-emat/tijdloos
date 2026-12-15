<?php

namespace App\Services\WordPress;

class ParsedImage
{
    public function __construct(
        public readonly int $mediaId,
        public readonly ?string $alt,
    ) {}
}
