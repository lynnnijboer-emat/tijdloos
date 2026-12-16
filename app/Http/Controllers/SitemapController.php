<?php

namespace App\Http\Controllers;

use App\Enums\ServiceAudience;
use App\Models\Project;
use App\Models\Region;
use App\Models\Service;
use Carbon\CarbonInterface;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class SitemapController extends Controller
{
    /**
     * Named routes of static pages without a model to take a lastmod from.
     *
     * This is the single place to add the static content pages of ticket #10 (e.g. "over-mij", "werkwijze")
     * once their routes exist; route names that are not registered are skipped.
     *
     * @var list<string>
     */
    private const array STATIC_PAGE_ROUTES = [
        'contact',
        'partners',
        'magazine',
    ];

    /**
     * Render the XML sitemap of all public pages, published projects and services.
     */
    public function __invoke(): Response
    {
        $projects = Project::query()
            ->published()
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at']);

        $services = Service::query()
            ->ordered()
            ->get(['id', 'slug', 'audience', 'updated_at']);

        $lastProjectUpdate = $this->latest($projects);
        $lastServiceUpdate = $this->latest($services);

        $urls = [
            $this->entry(route('home'), $this->mostRecent([$lastProjectUpdate, $lastServiceUpdate])),
            $this->entry(route('portfolio.index'), $lastProjectUpdate),
            ...$projects->map(fn (Project $project): array => $this->entry(
                route('portfolio.show', $project),
                $project->updated_at,
            )),
            $this->entry(route('services.index'), $lastServiceUpdate),
            ...array_map(fn (ServiceAudience $audience): array => $this->entry(
                route('services.audience', ['audience' => $audience]),
                $this->latest($services->filter(fn (Service $service): bool => $service->audience === $audience)),
            ), ServiceAudience::cases()),
            ...$services->map(fn (Service $service): array => $this->entry(
                route('services.show', $service),
                $service->updated_at,
            )),
            ...Region::query()->published()->orderBy('name')->get(['id', 'name', 'slug', 'updated_at'])->map(
                fn (Region $region): array => $this->entry(route('regions.show', $region), $this->mostRecent([
                    $region->updated_at,
                    $this->latest($region->matchingProjects()->get(['id', 'updated_at'])),
                ])),
            ),
            ...collect(self::STATIC_PAGE_ROUTES)
                ->filter(fn (string $routeName): bool => Route::has($routeName))
                ->map(fn (string $routeName): array => $this->entry(route($routeName), null)),
        ];

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * @return array{loc: string, lastmod: string|null}
     */
    private function entry(string $url, ?CarbonInterface $lastModified): array
    {
        return [
            'loc' => $url,
            'lastmod' => $lastModified?->toAtomString(),
        ];
    }

    /**
     * The most recent "updated_at" of the given models.
     *
     * @param  Collection<array-key, covariant Project|Service>  $models
     */
    private function latest(Collection $models): ?CarbonInterface
    {
        return $this->mostRecent($models->map(fn (Project|Service $model): ?CarbonInterface => $model->updated_at)->all());
    }

    /**
     * @param  array<array-key, CarbonInterface|null>  $dates
     */
    private function mostRecent(array $dates): ?CarbonInterface
    {
        $mostRecent = null;

        foreach ($dates as $date) {
            if ($date !== null && ($mostRecent === null || $date->greaterThan($mostRecent))) {
                $mostRecent = $date;
            }
        }

        return $mostRecent;
    }
}
