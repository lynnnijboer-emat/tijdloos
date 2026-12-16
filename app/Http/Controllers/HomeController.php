<?php

namespace App\Http\Controllers;

use App\Enums\ServiceAudience;
use App\Models\Category;
use App\Models\Project;
use App\Models\Review;
use App\Models\Service;
use App\Services\ImageVariants;
use App\Services\SeoMeta;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * The number of projects shown in the "Inspiratie begint hier" section.
     */
    private const int LatestProjectsCount = 6;

    /**
     * The maximum number of reviews shown in the "Recensies van klanten" section.
     */
    private const int ReviewsCount = 6;

    public function __invoke(ImageVariants $imageVariants): Response
    {
        return Inertia::render('Home', [
            'services' => $this->services(),
            'projects' => $this->latestProjects($imageVariants),
            'reviews' => $this->reviews(),
            'maxReviewRating' => Review::MaxRating,
            'writeReviewUrl' => $this->writeReviewUrl(),
        ])->withViewData('seo', new SeoMeta(canonical: route('home')));
    }

    /**
     * @return list<array{title: string, slug: string, image_url: string|null, image_srcset: string}>
     */
    private function services(): array
    {
        $services = Service::query()
            ->where('audience', ServiceAudience::Private)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(Service::CARD_COLUMNS)
            ->map(fn (Service $service): array => $service->toCard());

        return array_values($services->all());
    }

    /**
     * @return list<array{author_name: string, rating: int, body: string, reviewed_at: string}>
     */
    private function reviews(): array
    {
        $reviews = Review::query()
            ->visible()
            ->ordered()
            ->limit(self::ReviewsCount)
            ->get()
            ->map(fn (Review $review): array => $review->toCard());

        return array_values($reviews->all());
    }

    /**
     * The Google page where visitors can leave a review, or null to hide the button.
     */
    private function writeReviewUrl(): ?string
    {
        $url = config('services.google_reviews.write_review_url');

        return is_string($url) && $url !== '' ? $url : null;
    }

    /**
     * @return list<array{title: string, slug: string, location: string|null, cover_image_url: string|null, cover_image_srcset: string, categories: list<array{name: string, slug: string}>}>
     */
    private function latestProjects(ImageVariants $imageVariants): array
    {
        $projects = Project::query()
            ->published()
            ->with('categories:id,name,slug')
            ->latest('published_at')
            ->latest('id')
            ->limit(self::LatestProjectsCount)
            ->get(['id', 'title', 'slug', 'location', 'cover_image_path', 'published_at'])
            ->map(fn (Project $project): array => [
                'title' => $project->title,
                'slug' => $project->slug,
                'location' => $project->location,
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
