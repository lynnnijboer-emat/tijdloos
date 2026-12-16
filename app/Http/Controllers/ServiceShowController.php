<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Service;
use App\Services\FaqPageSchema;
use App\Services\HtmlSanitizer;
use App\Services\SeoMeta;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ServiceShowController extends Controller
{
    private const int OTHER_SERVICES_LIMIT = 3;

    private const int SERVICE_PROJECTS_LIMIT = 3;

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
        $seoTitle = filled($service->seo_title) ? $service->seo_title : $service->title;
        $faqs = $service->filledFaqs();

        return Inertia::render('Services/Show', [
            'service' => [
                'title' => $service->title,
                'slug' => $service->slug,
                'seo_title' => $seoTitle,
                'audience' => [
                    'value' => $service->audience->value,
                    'label' => $service->audience->label(),
                ],
                'description' => $description,
                'details_heading' => $service->details_heading,
                'details' => $sanitizer->sanitize($service->details),
                'expectations' => $this->filledItems($service->expectations),
                'features' => $this->filledItems($service->features),
                'price_card' => $this->priceCard($service),
                'faqs' => $faqs,
                'image_url' => $service->imageUrl(),
                'image_srcset' => $service->imageSrcset(),
            ],
            'otherServices' => $otherServices,
            'serviceProjects' => $this->serviceProjects($service),
        ])->withViewData('seo', new SeoMeta(
            title: $seoTitle,
            description: filled($service->seo_description)
                ? $service->seo_description
                : SeoMeta::excerpt($description) ?? "{$service->title}: een dienst van Tijdloos Thuis.",
            image: filled($service->seo_image) ? Storage::disk('public')->url($service->seo_image) : $service->imageUrl(),
            canonical: route('services.show', $service),
        ))->withViewData('faqSchema', FaqPageSchema::from($faqs));
    }

    /**
     * The newest published projects this service was part of, for the "Projecten met deze dienst" block.
     *
     * @return list<array{title: string, slug: string, location: string|null, cover_image_url: string|null, cover_image_srcset: string, categories: list<array{name: string, slug: string}>}>
     */
    private function serviceProjects(Service $service): array
    {
        $projects = $service->projects()
            ->published()
            ->with('categories:id,name,slug')
            ->latest('published_at')
            ->latest('projects.id')
            ->limit(self::SERVICE_PROJECTS_LIMIT)
            ->get(array_map(fn (string $column): string => "projects.{$column}", Project::CARD_COLUMNS))
            ->map(fn (Project $project): array => $project->toCard());

        return array_values($projects->all());
    }

    /**
     * The price card of a service, or null when it has no price card content.
     *
     * @return array{title: string|null, subtitle: string|null, price: string|null, features: list<string>}|null
     */
    private function priceCard(Service $service): ?array
    {
        $features = $this->filledItems($service->price_features);

        if ($service->price_title === null && $service->price === null && $features === []) {
            return null;
        }

        return [
            'title' => $service->price_title,
            'subtitle' => $service->price_subtitle,
            'price' => $service->price === null ? null : self::formatPrice($service->price),
            'features' => $features,
        ];
    }

    /**
     * Format a decimal amount the Dutch way, without cents for whole amounts: "€ 125" or "€ 1.250,50".
     */
    private static function formatPrice(string $amount): string
    {
        $value = (float) $amount;
        $decimals = fmod($value, 1.0) === 0.0 ? 0 : 2;

        return '€ '.number_format($value, $decimals, ',', '.');
    }

    /**
     * Keep only the non-empty string items of a stored JSON list, trimmed and without duplicates.
     *
     * @param  array<array-key, mixed>|null  $items
     * @return list<string>
     */
    private function filledItems(?array $items): array
    {
        $filledItems = array_filter(
            $items ?? [],
            fn (mixed $item): bool => is_string($item) && trim($item) !== '',
        );

        return array_values(array_unique(array_map(trim(...), $filledItems)));
    }
}
