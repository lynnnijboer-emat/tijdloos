<?php

namespace App\Models;

use App\Concerns\GeneratesImageVariants;
use Database\Factories\ProjectImageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $project_id
 * @property string $path
 * @property string|null $alt
 * @property int $sort_order
 */
class ProjectImage extends Model
{
    use GeneratesImageVariants;

    /** @use HasFactory<ProjectImageFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'path',
        'alt',
        'sort_order',
    ];

    /**
     * @return list<string>
     */
    public function imageVariantAttributes(): array
    {
        return ['path'];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
