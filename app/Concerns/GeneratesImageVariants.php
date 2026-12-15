<?php

namespace App\Concerns;

use App\Services\ImageVariants;

/**
 * Queues the generation of responsive image variants when an image path attribute is set or changed.
 *
 * Models using this trait list their image path attributes in `imageVariantAttributes()`.
 */
trait GeneratesImageVariants
{
    /**
     * Attributes holding a path to an image on the public disk.
     *
     * @return list<string>
     */
    abstract public function imageVariantAttributes(): array;

    public static function bootGeneratesImageVariants(): void
    {
        static::created(function (self $model): void {
            $model->queueImageVariants(fn (string $attribute): bool => true);
        });

        static::updated(function (self $model): void {
            $model->queueImageVariants(fn (string $attribute): bool => $model->wasChanged($attribute));
        });
    }

    /**
     * @param  callable(string): bool  $shouldGenerate
     */
    private function queueImageVariants(callable $shouldGenerate): void
    {
        foreach ($this->imageVariantAttributes() as $attribute) {
            $path = $this->getAttribute($attribute);

            if (is_string($path) && $path !== '' && $shouldGenerate($attribute)) {
                dispatch(static function () use ($path): void {
                    app(ImageVariants::class)->generate($path);
                })->afterCommit();
            }
        }
    }
}
