<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Project;
use App\Services\ImageVariants;
use App\Services\SeoMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProjectIndexController extends Controller
{
    private const int PER_PAGE = 24;

    /**
     * Show the portfolio overview, optionally filtered on a category slug.
     *
     * A page number beyond the last page redirects to the last page.
     */
    public function __invoke(Request $request, ImageVariants $imageVariants): Response|RedirectResponse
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
            ->withQueryString();

        if ($projects->currentPage() > $projects->lastPage()) {
            return redirect()->to($projects->url($projects->lastPage()));
        }

        $projects = $projects->through(fn (Project $project): array => [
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
        ])->withViewData('seo', new SeoMeta(
            title: 'Portfolio',
            description: 'Bekijk het portfolio van Tijdloos Thuis: interieurontwerp en styling voor woningen en bedrijven, van advies tot complete metamorfose.',
            canonical: route('portfolio.index', array_filter([
                'categorie' => $activeCategory?->slug,
                'page' => $projects->currentPage() > 1 ? $projects->currentPage() : null,
            ])),
        ));
    }
}
