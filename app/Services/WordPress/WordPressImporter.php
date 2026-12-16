<?php

namespace App\Services\WordPress;

use App\Enums\ServiceAudience;
use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Imports categories, projects (posts) and services (the "dienst" post type) from a WordPress site.
 *
 * Re-running the import updates existing records by their WordPress id.
 */
class WordPressImporter
{
    private const string UNCATEGORIZED_SLUG = 'uncategorized';

    private ?Closure $reportProgress = null;

    public function __construct(
        private readonly WordPressClient $client,
        private readonly ElementorPageParser $parser,
        private readonly ?MediaImporter $mediaImporter,
    ) {}

    /**
     * @param  (Closure(string): void)|null  $reportProgress
     */
    public function import(?Closure $reportProgress = null): ImportSummary
    {
        $this->reportProgress = $reportProgress;
        $summary = new ImportSummary;

        $categoryIds = $this->importCategories($summary);
        $this->importProjects($summary, $categoryIds);
        $this->importServices($summary);

        return $summary;
    }

    /**
     * @return array<int, int> Local category ids keyed by WordPress category id.
     */
    private function importCategories(ImportSummary $summary): array
    {
        $categoryIds = [];

        foreach ($this->client->collection('categories', ['_fields' => 'id,name,slug']) as $item) {
            $slug = $this->string($item, 'slug');

            if ($slug === self::UNCATEGORIZED_SLUG) {
                continue;
            }

            $category = Category::query()->updateOrCreate(
                ['wordpress_id' => $this->int($item, 'id')],
                ['name' => $this->decode($this->string($item, 'name')), 'slug' => $slug],
            );

            $categoryIds[$this->int($item, 'id')] = $category->id;
            $summary->categories++;
        }

        return $categoryIds;
    }

    /**
     * @param  array<int, int>  $categoryIds
     */
    private function importProjects(ImportSummary $summary, array $categoryIds): void
    {
        $posts = $this->client->collection('posts', ['_fields' => 'id,slug,link,title,date_gmt,categories,featured_media']);
        $locations = $this->projectLocations();

        foreach ($posts as $post) {
            $title = $this->decode($this->string($post, 'title.rendered'));
            $this->progress("Project: {$title}");

            $page = $this->parser->parseProject($this->client->html($this->string($post, 'link')));

            $project = Project::query()->updateOrCreate(
                ['wordpress_id' => $this->int($post, 'id')],
                [
                    'title' => $title,
                    'slug' => $this->string($post, 'slug'),
                    'location' => $locations[$this->string($post, 'slug')] ?? null,
                    'content' => $page->content,
                    'published_at' => Carbon::parse($this->string($post, 'date_gmt'), 'UTC'),
                ],
            );

            /** @var list<int> $wordPressCategoryIds */
            $wordPressCategoryIds = Arr::wrap($post['categories'] ?? []);
            $project->categories()->sync(array_values(array_filter(
                array_map(fn (int $id): ?int => $categoryIds[$id] ?? null, $wordPressCategoryIds),
            )));

            if ($this->mediaImporter !== null) {
                $this->importProjectMedia($summary, $project, $this->int($post, 'featured_media'), $page);
            }

            $summary->projects++;
        }
    }

    /**
     * Places shown under the project cards on the portfolio overview, keyed by slug. The import
     * goes on without them when that page cannot be read.
     *
     * @return array<string, string>
     */
    private function projectLocations(): array
    {
        try {
            return $this->parser->parseLoopCardDescriptions($this->client->pageHtml('portfolio/'));
        } catch (RequestException|ConnectionException) {
            $this->progress('Portfolio-overzicht niet bereikbaar; plaatsen worden overgeslagen.');

            return [];
        }
    }

    private function importProjectMedia(ImportSummary $summary, Project $project, int $featuredMediaId, ParsedProjectPage $page): void
    {
        $cover = $featuredMediaId > 0 ? $this->importMedia($summary, $featuredMediaId, $project->title) : null;
        $project->update(['cover_image_path' => $cover['path'] ?? null]);

        $project->images()->delete();

        foreach ($page->images as $sortOrder => $image) {
            $stored = $this->importMedia($summary, $image->mediaId, $project->title);

            if ($stored !== null) {
                $project->images()->create([
                    'path' => $stored['path'],
                    'alt' => $image->alt ?? $stored['alt'],
                    'sort_order' => $sortOrder,
                ]);
            }
        }
    }

    private function importServices(ImportSummary $summary): void
    {
        $audiences = [];

        foreach ($this->client->collection('pakket', ['_fields' => 'id,slug']) as $term) {
            $audiences[$this->int($term, 'id')] = ServiceAudience::tryFrom($this->string($term, 'slug'));
        }

        $services = $this->client->collection('dienst', ['_fields' => 'id,slug,link,title,pakket,featured_media']);

        foreach ($services as $sortOrder => $item) {
            $title = $this->decode($this->string($item, 'title.rendered'));
            $this->progress("Dienst: {$title}");

            /** @var list<int> $termIds */
            $termIds = Arr::wrap($item['pakket'] ?? []);
            $audience = $audiences[$termIds[0] ?? 0] ?? null;

            if ($audience === null) {
                $audience = ServiceAudience::Private;
                $summary->warnings[] = "Dienst \"{$title}\" heeft geen bekend pakket; ingesteld op Particulier.";
            }

            $page = $this->parser->parseService($this->client->html($this->string($item, 'link')));

            $service = Service::query()->updateOrCreate(
                ['wordpress_id' => $this->int($item, 'id')],
                [
                    'title' => $title,
                    'slug' => $this->string($item, 'slug'),
                    'audience' => $audience,
                    'description' => $page->description,
                    'details_heading' => $page->detailsHeading,
                    'details' => $page->details,
                    'expectations' => $page->expectations,
                    'features' => $page->features,
                    'price_title' => $page->priceTitle,
                    'price_subtitle' => $page->priceSubtitle,
                    'price' => $page->price,
                    'price_features' => $page->priceFeatures === [] ? null : $page->priceFeatures,
                    'sort_order' => $sortOrder,
                ],
            );

            if ($this->mediaImporter !== null) {
                $mediaId = $page->image->mediaId ?? $this->int($item, 'featured_media');
                $stored = $mediaId > 0 ? $this->importMedia($summary, $mediaId, $title) : null;
                $service->update(['image_path' => $stored['path'] ?? null]);
            }

            $summary->services++;
        }
    }

    /**
     * @return array{path: string, alt: string|null}|null
     */
    private function importMedia(ImportSummary $summary, int $mediaId, string $context): ?array
    {
        $stored = $this->mediaImporter?->import($mediaId);

        if ($stored === null) {
            $summary->warnings[] = "Afbeelding {$mediaId} bij \"{$context}\" kon niet worden opgehaald.";

            return null;
        }

        $summary->images++;

        return $stored;
    }

    private function progress(string $message): void
    {
        if ($this->reportProgress !== null) {
            ($this->reportProgress)($message);
        }
    }

    private function decode(string $value): string
    {
        return trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function string(array $item, string $key): string
    {
        $value = Arr::get($item, $key);

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function int(array $item, string $key): int
    {
        $value = Arr::get($item, $key);

        return is_numeric($value) ? (int) $value : 0;
    }
}
