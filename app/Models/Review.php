<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A customer review, managed by hand in Filament.
 *
 * @property int $id
 * @property string $author_name
 * @property int $rating
 * @property string $body
 * @property CarbonImmutable $reviewed_at
 * @property bool $is_visible
 * @property int $sort_order
 */
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    public const int MinRating = 1;

    public const int MaxRating = 5;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'author_name',
        'rating',
        'body',
        'reviewed_at',
        'is_visible',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'reviewed_at' => 'date',
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Representation used on the public website.
     *
     * @return array{author_name: string, rating: int, body: string, reviewed_at: string}
     */
    public function toCard(): array
    {
        return [
            'author_name' => $this->author_name,
            'rating' => $this->rating,
            'body' => $this->body,
            'reviewed_at' => $this->reviewed_at->toDateString(),
        ];
    }

    /**
     * @param  Builder<Review>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_visible', true);
    }

    /**
     * @param  Builder<Review>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderByDesc('reviewed_at')->orderByDesc('id');
    }
}
