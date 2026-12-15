<?php

namespace App\Http\Controllers;

use App\Enums\ServiceAudience;
use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use App\Services\ImageVariants;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * The number of projects shown in the "Inspiratie begint hier" section.
     */
    private const int LatestProjectsCount = 6;

    public function __invoke(ImageVariants $imageVariants): Response
    {
        return Inertia::render('Home', [
            'services' => $this->services(),
            'projects' => $this->latestProjects($imageVariants),
        ]);
    }

    /**
     * @return list<array{title: string, slug: string}>
     */
    private function services(): array
    {
        $services = Service::query()
            ->where('audience', ServiceAudience::Private)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title', 'slug'])
            ->map(fn (Service $service): array => [
                'title' => $service->title,
                'slug' => $service->slug,
            ]);

        return array_values($services->all());
    }

    /**
     * @return list<array{title: string, slug: string, cover_image_url: string|null, cover_image_srcset: string, categories: list<array{name: string, slug: string}>}>
     */
    private function latestProjects(ImageVariants $imageVariants): array
    {
        $projects = Project::query()
            ->published()
            ->with('categories:id,name,slug')
            ->latest('published_at')
            ->latest('id')
            ->limit(self::LatestProjectsCount)
            ->get(['id', 'title', 'slug', 'cover_image_path', 'published_at'])
            ->map(fn (Project $project): array => [
                'title' => $project->title,
                'slug' => $project->slug,
                'cover_image_url' => $project->cover_image_path !== null
                    ? Storage::disk('public')->url($project->cover_image_path)
                    : null,
                'cover_image_srcset' => $imageVariants->srcset($project->cover_image_path),
                'categories' => array_values(
                    $project->categories
                        ->map(fn (Category $category): array => [
                            'name' => $category->name,
                            'slug' => $category->slug,
                        ])
                        ->all(),
                ),
            ]);

        return array_values($projects->all());
    }
}
