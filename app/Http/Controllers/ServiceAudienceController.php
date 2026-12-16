<?php

namespace App\Http\Controllers;

use App\Enums\ServiceAudience;
use App\Models\Service;
use App\Services\SeoMeta;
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
        ])->withViewData('seo', new SeoMeta(
            title: "Diensten {$audience->label()}",
            description: match ($audience) {
                ServiceAudience::Private => 'De diensten van Tijdloos Thuis voor particulieren: van interieuradvies aan huis tot een compleet ontwerp en styling van je woning.',
                ServiceAudience::Business => 'De diensten van Tijdloos Thuis voor bedrijven: interieurontwerp en styling voor kantoren, winkels, horeca en andere zakelijke ruimtes.',
            },
            canonical: route('services.audience', ['audience' => $audience]),
        ));
    }
}
