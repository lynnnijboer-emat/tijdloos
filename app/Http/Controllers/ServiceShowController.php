<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\HtmlSanitizer;
use App\Services\SeoMeta;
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

        $description = $sanitizer->sanitize($service->description);

        return Inertia::render('Services/Show', [
            'service' => [
                'title' => $service->title,
                'slug' => $service->slug,
                'audience' => [
                    'value' => $service->audience->value,
                    'label' => $service->audience->label(),
                ],
                'description' => $description,
                'expectations' => $this->filledItems($service->expectations),
                'features' => $this->filledItems($service->features),
                'image_url' => $service->imageUrl(),
                'image_srcset' => $service->imageSrcset(),
            ],
            'otherServices' => $otherServices,
        ])->withViewData('seo', new SeoMeta(
            title: $service->title,
            description: SeoMeta::excerpt($description) ?? "{$service->title}: een dienst van Tijdloos Thuis.",
            image: $service->imageUrl(),
            canonical: route('services.show', $service),
        ));
    }

    /**
     * Keep only non-empty string items of a stored JSON list.
     *
     * @param  array<array-key, mixed>|null  $items
     * @return list<string>
     */
    private function filledItems(?array $items): array
    {
        return array_values(array_filter(
            $items ?? [],
            fn (mixed $item): bool => is_string($item) && trim($item) !== '',
        ));
    }
}
