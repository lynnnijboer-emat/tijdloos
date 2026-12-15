<?php

namespace App\Services\WordPress;

class ImportSummary
{
    /**
     * @param  list<string>  $warnings
     */
    public function __construct(
        public int $categories = 0,
        public int $projects = 0,
        public int $services = 0,
        public int $images = 0,
        public array $warnings = [],
    ) {}
}
