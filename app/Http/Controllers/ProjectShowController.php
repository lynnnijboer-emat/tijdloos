<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\ProjectImage;
use App\Services\HtmlSanitizer;
use App\Services\ImageVariants;
use App\Services\SeoMeta;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProjectShowController extends Controller
{
    /**
     * Show a published portfolio project with its before/after sliders and photo gallery.
     */
    public function __invoke(Project $project, HtmlSanitizer $sanitizer, ImageVariants $imageVariants): Response
    {
        abort_if($project->published_at === null || $project->published_at->isFuture(), 404);

        $project->load(['images', 'comparisons']);

        $disk = Storage::disk('public');
        $content = $sanitizer->sanitize($project->content);
        $coverImageUrl = $project->cover_image_path !== null ? $disk->url($project->cover_image_path) : null;
        $seoTitle = filled($project->seo_title) ? $project->seo_title : $project->title;

        return Inertia::render('Portfolio/Show', [
            'project' => [
                'title' => $project->title,
                'slug' => $project->slug,
                'seoTitle' => $seoTitle,
                'content' => $content,
                'coverImageUrl' => $coverImageUrl,
                'coverImageSrcset' => $imageVariants->srcset($project->cover_image_path),
                'images' => $project->images->map(fn (ProjectImage $image): array => [
                    'id' => $image->id,
                    'url' => $disk->url($image->path),
                    'srcset' => $imageVariants->srcset($image->path),
                    'alt' => $image->alt ?? '',
                ])->values()->all(),
                'comparisons' => $project->comparisons->map(fn (ProjectComparison $comparison): array => [
                    'id' => $comparison->id,
                    'caption' => $comparison->caption,
                    'before' => [
                        'url' => $disk->url($comparison->before_path),
                        'srcset' => $imageVariants->srcset($comparison->before_path),
                    ],
                    'after' => [
                        'url' => $disk->url($comparison->after_path),
                        'srcset' => $imageVariants->srcset($comparison->after_path),
                    ],
                ])->values()->all(),
            ],
        ])->withViewData('seo', new SeoMeta(
            title: $seoTitle,
            description: filled($project->seo_description)
                ? $project->seo_description
                : SeoMeta::excerpt($content) ?? "{$project->title}: een interieurproject van Tijdloos Thuis.",
            image: filled($project->seo_image) ? $disk->url($project->seo_image) : $coverImageUrl,
            canonical: route('portfolio.show', $project),
            type: 'article',
        ));
    }
}
