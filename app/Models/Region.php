<?php

namespace App\Models;

use Database\Factories\RegionFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A place the studio works in, with its own landing page for local search ("Interieurontwerp in Oldenzaal").
 *
 * Projects are matched on their "location" (Plaats) field instead of a separate relation, so the client
 * only has to fill in the place once on the project itself.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $intro
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property bool $is_published
 */
class Region extends Model
{
    /** @use HasFactory<RegionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'intro',
        'seo_title',
        'seo_description',
        'is_published',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    /**
     * The page heading, which is also the default SEO title.
     */
    public function heading(): string
    {
        return "Interieurontwerp in {$this->name}";
    }

    /**
     * Published projects whose place matches the region name, ignoring case and surrounding spaces.
     *
     * @return Builder<Project>
     */
    public function matchingProjects(): Builder
    {
        return Project::query()
            ->published()
            ->whereRaw('LOWER(TRIM(location)) = ?', [mb_strtolower(trim($this->name))]);
    }

    /**
     * @param  Builder<Region>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }
}
