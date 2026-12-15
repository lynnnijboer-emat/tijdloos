<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class PartnersController extends Controller
{
    /**
     * Show the partner logos listed in config/partners.php.
     */
    public function __invoke(): Response
    {
        /** @var list<array{name: string, logo: string, url: string|null}> $partners */
        $partners = config('partners.partners', []);

        return Inertia::render('Partners', [
            'partners' => array_map(
                fn (array $partner): array => [
                    'name' => $partner['name'],
                    'logo_url' => asset($partner['logo']),
                    'url' => $partner['url'],
                ],
                $partners,
            ),
        ]);
    }
}
