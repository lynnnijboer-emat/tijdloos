<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Service;
use App\Services\ImageVariants;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('images:generate-variants
    {--force : Regenerate variants that already exist}')]
#[Description('Generate responsive WebP variants for all project and service images')]
class GenerateImageVariantsCommand extends Command
{
    public function handle(ImageVariants $imageVariants): int
    {
        $paths = $this->imagePaths();
        $force = (bool) $this->option('force');
        $skipped = [];

        $this->info('Varianten genereren voor '.count($paths).' afbeeldingen');

        $this->withProgressBar($paths, function (string $path) use ($imageVariants, $force, &$skipped): void {
            if ($imageVariants->generate($path, $force) === []) {
                $skipped[] = $path;
            }
        });

        $this->newLine(2);

        foreach ($skipped as $path) {
            $this->warn("Overgeslagen (ontbreekt of is geen afbeelding): {$path}");
        }

        $this->info('Klaar: '.(count($paths) - count($skipped)).' afbeeldingen verwerkt, '.count($skipped).' overgeslagen.');

        return self::SUCCESS;
    }

    /**
     * All distinct image paths stored on projects, project photos and services.
     *
     * @return list<string>
     */
    private function imagePaths(): array
    {
        $paths = Project::query()->whereNotNull('cover_image_path')->pluck('cover_image_path')
            ->merge(ProjectImage::query()->pluck('path'))
            ->merge(Service::query()->whereNotNull('image_path')->pluck('image_path'))
            ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
            ->unique()
            ->values()
            ->all();

        /** @var list<string> $paths */
        return $paths;
    }
}
