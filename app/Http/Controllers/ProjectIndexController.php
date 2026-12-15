<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProjectIndexController extends Controller
{
    private const int PER_PAGE = 24;

    /**
     * Show the portfolio overview, optionally filtered on a category slug.
     */
    public function __invoke(Request $request): Response
    {
        $categories = Category::query()
            ->whereHas('projects', function (Builder $query): void {
                /** @var Builder<Project> $query */
                $query->published();
            })
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $requestedSlug = $request->query('categorie');
        $activeCategory = is_string($requestedSlug)
            ? $categories->firstWhere('slug', $requestedSlug)
            : null;

        $projects = Project::query()
            ->published()
            ->with('categories:id,name,slug')
            ->when($activeCategory, fn (Builder $query, Category $category) => $query->whereHas(
                'categories',
                fn (Builder $categoryQuery) => $categoryQuery->whereKey($category->id),
            ))
            ->latest('published_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Project $project): array => [
                'id' => $project->id,
                'title' => $project->title,
                'slug' => $project->slug,
                'cover_image_url' => $project->cover_image_path !== null
                    ? Storage::disk('public')->url($project->cover_image_path)
                    : null,
                'categories' => $project->categories
                    ->map(fn (Category $category): array => [
                        'name' => $category->name,
                        'slug' => $category->slug,
                    ])
                    ->values()
                    ->all(),
            ]);

        return Inertia::render('Portfolio/Index', [
            'projects' => $projects,
            'categories' => $categories
                ->map(fn (Category $category): array => [
                    'name' => $category->name,
                    'slug' => $category->slug,
                ])
                ->values()
                ->all(),
            'activeCategory' => $activeCategory?->slug,
        ]);
    }
}
