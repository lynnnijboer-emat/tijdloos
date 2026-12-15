<?php

namespace App\Services\WordPress;

class ParsedServicePage
{
    /**
     * @param  list<string>  $expectations
     * @param  list<string>  $features
     * @param  list<string>  $priceFeatures
     */
    public function __construct(
        public readonly ?string $description,
        public readonly array $expectations,
        public readonly array $features,
        public readonly ?ParsedImage $image,
        public readonly ?string $detailsHeading = null,
        public readonly ?string $details = null,
        public readonly ?string $priceTitle = null,
        public readonly ?string $priceSubtitle = null,
        public readonly ?string $price = null,
        public readonly array $priceFeatures = [],
    ) {}
}
