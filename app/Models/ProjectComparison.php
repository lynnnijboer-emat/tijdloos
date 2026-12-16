<?php

namespace App\Models;

use App\Concerns\GeneratesImageVariants;
use Database\Factories\ProjectComparisonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A before/after photo pair of a portfolio project, shown as a comparison slider.
 *
 * @property int $id
 * @property int $project_id
 * @property string $before_path
 * @property string $after_path
 * @property string|null $caption
 * @property int $sort_order
 */
class ProjectComparison extends Model
{
    use GeneratesImageVariants;

    /** @use HasFactory<ProjectComparisonFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'before_path',
        'after_path',
        'caption',
        'sort_order',
    ];

    /**
     * @return list<string>
     */
    public function imageVariantAttributes(): array
    {
        return ['before_path', 'after_path'];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
