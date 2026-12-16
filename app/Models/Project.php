<?php

namespace App\Models;

use App\Concerns\GeneratesImageVariants;
use Carbon\CarbonImmutable;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
