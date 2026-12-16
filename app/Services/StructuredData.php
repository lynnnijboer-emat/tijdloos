<?php

namespace App\Services;

use App\Enums\ServiceAudience;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\URL;

/**
 * Schema.org structured data (JSON-LD) rendered server-side in the root Blade view: a site-wide LocalBusiness
 * block from config/seo.php, plus a BreadcrumbList on project, service and static content pages.
 */
final class StructuredData
{
    /**
     * Flags that keep the JSON safe inside a <script> element: "<", ">", "&", "'" and '"' become \u escapes.
     * Invalid UTF-8 (e.g. in imported titles) is replaced rather than failing the whole page.
     */
    public const int JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

    /**
     * Breadcrumb trails of the static pages, keyed by Inertia component: route names from the homepage down.
     * The names match the titles the Vue pages pass to PublicLayout; keep them in step.
     *
     * @var array<string, list<array{0: string, 1: string}>>
     */
    private const array STATIC_TRAILS = [
        'Pages/About' => [['Over mij', 'pages.about']],
        'Pages/Individuals' => [['Particulier', 'pages.individuals']],
        'Pages/Business' => [['Zakelijk', 'pages.business']],
        'Pages/ProcessIndividuals' => [['Particulier', 'pages.individuals'], ['Werkwijze particulier', 'pages.process.individuals']],
        'Pages/ProcessBusiness' => [['Zakelijk', 'pages.business'], ['Werkwijze zakelijk', 'pages.process.business']],
        'Privacy' => [['Privacyverklaring', 'privacy']],
    ];

    /**
     * The JSON-LD document for a page, ready to place inside <script type="application/ld+json">.
     *
     * @param  array<string, mixed>  $page  The Inertia page object.
     */
    public static function render(array $page, ?Route $route): string
    {
        $component = is_string($page['component'] ?? null) ? $page['component'] : '';

        $graph = [self::business()];
        $breadcrumbs = self::breadcrumbs(self::trail($component, $route));

        if ($breadcrumbs !== null) {
            $graph[] = $breadcrumbs;
        }

        return json_encode(['@context' => 'https://schema.org', '@graph' => $graph], self::JSON_FLAGS);
    }

    /**
     * The LocalBusiness block, leaving out every fact that is empty in config/seo.php.
     *
     * @return array<string, mixed>
     */
    public static function business(): array
    {
        $address = array_filter([
            'streetAddress' => self::configString('seo.business.address.street_address'),
            'postalCode' => self::configString('seo.business.address.postal_code'),
            'addressLocality' => self::configString('seo.business.address.address_locality'),
            'addressRegion' => self::configString('seo.business.address.address_region'),
            'addressCountry' => self::configString('seo.business.address.address_country'),
        ]);

        $logo = self::configString('seo.business.logo');

        return array_filter([
            '@type' => self::configString('seo.business.type') ?? 'LocalBusiness',
            '@id' => URL::to('/').'#business',
            'name' => SeoMeta::siteName(),
            'description' => self::configString('seo.description'),
            'url' => URL::to('/'),
            'logo' => $logo !== null ? URL::to($logo) : null,
            'image' => $logo !== null ? URL::to($logo) : null,
            'telephone' => self::configString('seo.business.telephone'),
            'email' => self::configString('seo.business.email'),
            'priceRange' => self::configString('seo.business.price_range'),
            'address' => $address !== [] ? ['@type' => 'PostalAddress', ...$address] : null,
            'areaServed' => self::configList('seo.business.area_served'),
            'openingHours' => self::configList('seo.business.opening_hours'),
            'sameAs' => self::configList('seo.business.same_as'),
        ], fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /**
     * A BreadcrumbList for a trail below the homepage, or null for an empty trail.
     *
     * @param  list<array{name: string, url: string}>  $trail
     * @return array<string, mixed>|null
     */
    public static function breadcrumbs(array $trail): ?array
    {
        if ($trail === []) {
            return null;
        }

        $items = [['name' => 'Home', 'url' => route('home')], ...$trail];

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ], $items, array_keys($items)),
        ];
    }

    /**
     * The breadcrumb trail below the homepage for a rendered page. Keyed by component rather than route name,
     * so an error page rendered for a matched route (e.g. an unpublished project) gets no breadcrumbs.
     *
     * @return list<array{name: string, url: string}>
     */
    private static function trail(string $component, ?Route $route): array
    {
        if (isset(self::STATIC_TRAILS[$component])) {
            return array_map(
                fn (array $crumb): array => ['name' => $crumb[0], 'url' => route($crumb[1])],
                self::STATIC_TRAILS[$component],
            );
        }

        $parameter = $route?->parameter(match ($component) {
            'Portfolio/Show' => 'project',
            'Services/Show' => 'service',
            'Services/Audience' => 'audience',
            default => '',
        });

        return match (true) {
            $component === 'Portfolio/Show' && $parameter instanceof Project => [
                ['name' => 'Portfolio', 'url' => route('portfolio.index')],
                ['name' => $parameter->title, 'url' => route('portfolio.show', $parameter)],
            ],
            $component === 'Services/Audience' && $parameter instanceof ServiceAudience => [
                ['name' => 'Diensten', 'url' => route('services.index')],
                self::audienceCrumb($parameter),
            ],
            $component === 'Services/Show' && $parameter instanceof Service => [
                ['name' => 'Diensten', 'url' => route('services.index')],
                self::audienceCrumb($parameter->audience),
                ['name' => $parameter->title, 'url' => route('services.show', $parameter)],
            ],
            default => [],
        };
    }

    /**
     * @return array{name: string, url: string}
     */
    private static function audienceCrumb(ServiceAudience $audience): array
    {
        return [
            'name' => "Diensten {$audience->label()}",
            'url' => route('services.audience', ['audience' => $audience]),
        ];
    }

    private static function configString(string $key): ?string
    {
        $value = config($key);

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    /**
     * @return list<string>
     */
    private static function configList(string $key): array
    {
        $value = config($key);

        return is_array($value)
            ? array_values(array_filter($value, fn (mixed $item): bool => is_string($item) && trim($item) !== ''))
            : [];
    }
}
