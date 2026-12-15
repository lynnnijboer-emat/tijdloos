<?php

namespace App\Models;

use App\Enums\ServiceAudience;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int|null $wordpress_id
 * @property string $title
 * @property string $slug
 * @property ServiceAudience $audience
 * @property string|null $description
 * @property list<string>|null $expectations
 * @property list<string>|null $features
 * @property string|null $image_path
 * @property int $sort_order
 */
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    /**
     * Columns needed to render a service card.
     *
     * @var list<string>
     */
    public const array CARD_COLUMNS = ['id', 'title', 'slug', 'audience', 'image_path', 'sort_order'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'wordpress_id',
        'title',
        'slug',
        'audience',
        'description',
        'expectations',
        'features',
        'image_path',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => ServiceAudience::class,
            'expectations' => 'array',
            'features' => 'array',
        ];
    }

    /**
     * Public URL of the service image, if any.
     */
    public function imageUrl(): ?string
    {
        return $this->image_path !== null
            ? Storage::disk('public')->url($this->image_path)
            : null;
    }

    /**
     * Minimal representation used for service cards.
     *
     * @return array{title: string, slug: string, image_url: string|null}
     */
    public function toCard(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'image_url' => $this->imageUrl(),
        ];
    }

    /**
     * @param  Builder<Service>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
