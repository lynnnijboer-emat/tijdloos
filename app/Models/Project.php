<?php

namespace App\Models;

use App\Concerns\GeneratesImageVariants;
use App\Services\ImageVariants;
use Carbon\CarbonImmutable;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int|null $wordpress_id
 * @property string $title
 * @property string $slug
 * @property string|null $location
 * @property string|null $content
 * @property string|null $cover_image_path
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $seo_image
 * @property CarbonImmutable|null $published_at
 */
class Project extends Model
{
    use GeneratesImageVariants;

    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * Columns needed to render a project card.
     *
     * @var list<string>
     */
    public const array CARD_COLUMNS = ['id', 'title', 'slug', 'location', 'cover_image_path', 'published_at'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'wordpress_id',
        'title',
        'slug',
        'location',
        'content',
        'cover_image_path',
        'seo_title',
        'seo_description',
        'seo_image',
        'published_at',
    ];

    /**
     * @return list<string>
     */
    public function imageVariantAttributes(): array
    {
        return ['cover_image_path'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * The services that were part of this project.
     *
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    /**
     * @return HasMany<ProjectImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProjectImage::class)->orderBy('sort_order');
    }

    /**
     * Before/after photo pairs, shown as comparison sliders on the project page.
     *
     * @return HasMany<ProjectComparison, $this>
     */
    public function comparisons(): HasMany
    {
        return $this->hasMany(ProjectComparison::class)->orderBy('sort_order');
    }

    /**
     * Minimal representation used for project cards. Load the categories first to avoid N+1 queries.
     *
     * @return array{title: string, slug: string, location: string|null, cover_image_url: string|null, cover_image_srcset: string, categories: list<array{name: string, slug: string}>}
     */
    public function toCard(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'location' => $this->location,
            'cover_image_url' => $this->cover_image_path !== null
                ? Storage::disk('public')->url($this->cover_image_path)
                : null,
            'cover_image_srcset' => app(ImageVariants::class)->srcset($this->cover_image_path),
            'categories' => array_values($this->categories
                ->map(fn (Category $category): array => [
                    'name' => $category->name,
                    'slug' => $category->slug,
                ])
                ->all()),
        ];
    }

    /**
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
