<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Project;
use App\Models\Region;
use App\Services\HtmlSanitizer;
use App\Services\ImageVariants;
use App\Services\SeoMeta;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class RegionShowController extends Controller
{
    private const int PROJECTS_LIMIT = 9;

    /**
     * Show the landing page of a published region with the latest projects in that place.
     */
    public function __invoke(Region $region, HtmlSanitizer $sanitizer, ImageVariants $imageVariants): Response
    {
        abort_unless($region->is_published, 404);

        $projects = $region->matchingProjects()
            ->with('categories:id,name,slug')
            ->latest('published_at')
            ->latest('id')
            ->limit(self::PROJECTS_LIMIT)
            ->get();

        $intro = $sanitizer->sanitize($region->intro);
        $introExcerpt = SeoMeta::excerpt($intro);
        $heading = $region->heading();
        $title = filled($region->seo_title) ? $region->seo_title : $heading;
        $coverImagePath = $projects->first(fn (Project $project): bool => $project->cover_image_path !== null)?->cover_image_path;

        return Inertia::render('Regions/Show', [
            'region' => [
                'name' => $region->name,
                'title' => $title,
                'heading' => $heading,
                'intro' => $introExcerpt === null && ! str_contains($intro, '<img') ? '' : $intro,
            ],
            'projects' => $projects->map(fn (Project $project): array => [
                'id' => $project->id,
                'title' => $project->title,
                'slug' => $project->slug,
                'location' => $project->location,
                'cover_image_url' => $project->cover_image_path !== null
                    ? Storage::disk('public')->url($project->cover_image_path)
                    : null,
                'cover_image_srcset' => $imageVariants->srcset($project->cover_image_path),
                'categories' => $project->categories
                    ->map(fn (Category $category): array => [
                        'name' => $category->name,
                        'slug' => $category->slug,
                    ])
                    ->values()
                    ->all(),
            ])->values()->all(),
        ])->withViewData('seo', new SeoMeta(
            title: $title,
            description: filled($region->seo_description)
                ? $region->seo_description
                : $introExcerpt ?? "{$heading}: interieurontwerp en styling door Tijdloos Thuis.",
            image: $coverImagePath !== null ? Storage::disk('public')->url($coverImagePath) : null,
            canonical: route('regions.show', $region),
        ));
    }
}
