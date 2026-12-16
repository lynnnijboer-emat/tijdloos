<?php

namespace App\Http\Controllers;

use App\Enums\ServiceAudience;
use App\Models\Service;
use App\Services\SeoMeta;
use Inertia\Inertia;
use Inertia\Response;

class ServiceIndexController extends Controller
{
    /**
     * Show all services, grouped per package (Particulier, Zakelijk).
     */
    public function __invoke(): Response
    {
        $servicesByAudience = Service::query()
            ->ordered()
            ->get(Service::CARD_COLUMNS)
            ->groupBy(fn (Service $service): string => $service->audience->value);

        $packages = array_map(
            fn (ServiceAudience $audience): array => [
                'audience' => $audience->value,
                'label' => $audience->label(),
                'services' => $servicesByAudience
                    ->get($audience->value, collect())
                    ->map(fn (Service $service): array => $service->toCard())
                    ->values()
                    ->all(),
            ],
            ServiceAudience::cases(),
        );

        return Inertia::render('Services/Index', [
            'packages' => $packages,
        ])->withViewData('seo', new SeoMeta(
            title: 'Diensten',
            description: 'Alle diensten van Tijdloos Thuis voor particulieren en bedrijven: interieuradvies, ontwerp en styling, overzichtelijk per doelgroep.',
            canonical: route('services.index'),
        ));
    }
}
