<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Service;
use App\Services\HtmlSanitizer;
use App\Services\ImageVariants;
use App\Services\SeoMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProjectShowController extends Controller
{
    private const int RELATED_PROJECTS_LIMIT = 3;

    /**
     * Show a published portfolio project with its photo gallery.
     */
    public function __invoke(Project $project, HtmlSanitizer $sanitizer, ImageVariants $imageVariants): Response
    {
        abort_if($project->published_at === null || $project->published_at->isFuture(), 404);

        $project->load([
            'images',
            'categories:id',
            'services' => function (BelongsToMany $query): void {
                /** @var BelongsToMany<Service, Project> $query */
                $query->ordered()->select(array_map(fn (string $column): string => "services.{$column}", Service::CARD_COLUMNS));
            },
        ]);

        $disk = Storage::disk('public');
        $content = $sanitizer->sanitize($project->content);
        $coverImageUrl = $project->cover_image_path !== null ? $disk->url($project->cover_image_path) : null;

        return Inertia::render('Portfolio/Show', [
            'project' => [
                'title' => $project->title,
                'slug' => $project->slug,
                'content' => $content,
                'coverImageUrl' => $coverImageUrl,
                'coverImageSrcset' => $imageVariants->srcset($project->cover_image_path),
                'images' => $project->images->map(fn (ProjectImage $image): array => [
                    'id' => $image->id,
                    'url' => $disk->url($image->path),
                    'srcset' => $imageVariants->srcset($image->path),
                    'alt' => $image->alt ?? '',
                ])->values()->all(),
            ],
            'projectServices' => $project->services
                ->map(fn (Service $service): array => $service->toCard())
                ->values()
                ->all(),
            'relatedProjects' => $this->relatedProjects($project),
        ])->withViewData('seo', new SeoMeta(
            title: $project->title,
            description: SeoMeta::excerpt($content) ?? "{$project->title}: een interieurproject van Tijdloos Thuis.",
            image: $coverImageUrl,
            canonical: route('portfolio.show', $project),
            type: 'article',
        ));
    }

    /**
     * Other published projects for the "Meer projecten" block: projects that share the most categories
     * come first, then projects in the same place, then the newest.
     *
     * @return list<array{title: string, slug: string, location: string|null, cover_image_url: string|null, cover_image_srcset: string, categories: list<array{name: string, slug: string}>}>
     */
    private function relatedProjects(Project $project): array
    {
        $categoryIds = $project->categories->modelKeys();
        $location = trim((string) $project->location);

        $projects = Project::query()
            ->published()
            ->whereKeyNot($project->getKey())
            ->with('categories:id,name,slug')
            ->withCount(['categories as shared_categories_count' => function (Builder $query) use ($categoryIds): void {
                $query->whereKey($categoryIds);
            }])
            ->orderByDesc('shared_categories_count')
            ->when($location !== '', fn (Builder $query) => $query->orderByRaw(
                'case when lower(trim(location)) = lower(?) then 0 else 1 end',
                [$location],
            ))
            ->latest('published_at')
            ->latest('id')
            ->limit(self::RELATED_PROJECTS_LIMIT)
            ->get(Project::CARD_COLUMNS)
            ->map(fn (Project $relatedProject): array => $relatedProject->toCard());

        return array_values($projects->all());
    }
}
