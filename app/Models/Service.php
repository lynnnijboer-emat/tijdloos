<?php

namespace App\Models;

use App\Concerns\GeneratesImageVariants;
use App\Enums\ServiceAudience;
use App\Services\ImageVariants;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int|null $wordpress_id
 * @property string $title
 * @property string $slug
 * @property ServiceAudience $audience
 * @property string|null $description
 * @property string|null $details_heading
 * @property string|null $details
 * @property list<string>|null $expectations
 * @property list<string>|null $features
 * @property string|null $price_title
 * @property string|null $price_subtitle
 * @property string|null $price
 * @property list<string>|null $price_features
 * @property list<mixed>|null $faqs Question/answer pairs: list<array{question: string, answer: string}> when saved from the admin
 * @property string|null $image_path
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $seo_image
 * @property int $sort_order
 */
class Service extends Model
{
    use GeneratesImageVariants;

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
        'details_heading',
        'details',
        'expectations',
        'features',
        'price_title',
        'price_subtitle',
        'price',
        'price_features',
        'faqs',
        'image_path',
        'seo_title',
        'seo_description',
        'seo_image',
        'sort_order',
    ];

    /**
     * @return list<string>
     */
    public function imageVariantAttributes(): array
    {
        return ['image_path'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => ServiceAudience::class,
            'expectations' => 'array',
            'features' => 'array',
            'price' => 'decimal:2',
            'price_features' => 'array',
            'faqs' => 'array',
        ];
    }

    /**
     * The portfolio projects this service was part of.
     *
     * @return BelongsToMany<Project, $this>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class);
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
     * `srcset` value with the responsive variants of the service image (empty without variants).
     */
    public function imageSrcset(): string
    {
        return app(ImageVariants::class)->srcset($this->image_path);
    }

    /**
     * Minimal representation used for service cards.
     *
     * @return array{title: string, slug: string, image_url: string|null, image_srcset: string}
     */
    public function toCard(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'image_url' => $this->imageUrl(),
            'image_srcset' => $this->imageSrcset(),
        ];
    }

    /**
     * The frequently asked questions that have both a question and an answer, trimmed.
     *
     * @return list<array{question: string, answer: string}>
     */
    public function filledFaqs(): array
    {
        $faqs = [];

        foreach ($this->faqs ?? [] as $faq) {
            $question = is_array($faq) && is_string($faq['question'] ?? null) ? trim($faq['question']) : '';
            $answer = is_array($faq) && is_string($faq['answer'] ?? null) ? trim($faq['answer']) : '';

            if ($question !== '' && $answer !== '') {
                $faqs[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $faqs;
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
