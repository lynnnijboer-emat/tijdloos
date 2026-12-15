<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectImage;
use App\Services\HtmlSanitizer;
use App\Services\SeoMeta;
use App\Services\ImageVariants;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProjectShowController extends Controller
{
    /**
     * Show a published portfolio project with its photo gallery.
     */
    public function __invoke(Project $project, HtmlSanitizer $sanitizer, ImageVariants $imageVariants): Response
    {
        abort_if($project->published_at === null || $project->published_at->isFuture(), 404);

        $project->load('images');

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
        ])->withViewData('seo', new SeoMeta(
            title: $project->title,
            description: SeoMeta::excerpt($content) ?? "{$project->title}: een interieurproject van Tijdloos Thuis.",
            image: $coverImageUrl,
            canonical: route('portfolio.show', $project),
            type: 'article',
        ));
    }
}
