<?php

namespace App\Models;

use App\Enums\ServiceAudience;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}
