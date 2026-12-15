<?php

namespace App\Http\Controllers;

use App\Enums\ServiceAudience;
use App\Models\Service;
use Inertia\Inertia;
use Inertia\Response;

class ServiceAudienceController extends Controller
{
    /**
     * Show the services of one package (particulier or zakelijk).
     */
    public function __invoke(ServiceAudience $audience): Response
    {
        $services = Service::query()
            ->where('audience', $audience)
            ->ordered()
            ->get(Service::CARD_COLUMNS)
            ->map(fn (Service $service): array => $service->toCard())
            ->values()
            ->all();

        return Inertia::render('Services/Audience', [
            'audience' => [
                'value' => $audience->value,
                'label' => $audience->label(),
            ],
            'services' => $services,
        ]);
    }
}
