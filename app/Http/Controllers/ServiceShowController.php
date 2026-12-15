<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Support\HtmlSanitizer;
use Inertia\Inertia;
use Inertia\Response;

class ServiceShowController extends Controller
{
    private const int OTHER_SERVICES_LIMIT = 3;

    /**
     * Show a single service with a few other services from the same package.
     */
    public function __invoke(Service $service, HtmlSanitizer $sanitizer): Response
    {
        $otherServices = Service::query()
            ->where('audience', $service->audience)
            ->whereKeyNot($service->getKey())
            ->ordered()
            ->limit(self::OTHER_SERVICES_LIMIT)
            ->get(Service::CARD_COLUMNS)
            ->map(fn (Service $otherService): array => $otherService->toCard())
            ->values()
            ->all();

        return Inertia::render('Services/Show', [
            'service' => [
                'title' => $service->title,
                'slug' => $service->slug,
                'audience' => [
                    'value' => $service->audience->value,
                    'label' => $service->audience->label(),
                ],
                'description' => $sanitizer->sanitize($service->description),
                'expectations' => array_values(array_filter($service->expectations ?? [], fn (string $item): bool => trim($item) !== '')),
                'features' => array_values(array_filter($service->features ?? [], fn (string $item): bool => trim($item) !== '')),
                'image_url' => $service->imageUrl(),
            ],
            'otherServices' => $otherServices,
        ]);
    }
}
