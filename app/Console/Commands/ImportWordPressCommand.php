<?php

namespace App\Console\Commands;

use App\Services\WordPress\ElementorPageParser;
use App\Services\WordPress\MediaImporter;
use App\Services\WordPress\WordPressClient;
use App\Services\WordPress\WordPressImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;

#[Signature('wordpress:import
    {--url= : Base URL of the WordPress site (defaults to services.wordpress.url)}
    {--uploads= : Local copy of wp-content/uploads, used before downloading media}
    {--without-media : Import content only, skip images}')]
#[Description('Import categories, projects and services from the WordPress site')]
class ImportWordPressCommand extends Command
{
    public function handle(): int
    {
        $url = $this->stringOption('url') ?? config()->string('services.wordpress.url');
        $uploadsPath = $this->stringOption('uploads') ?? $this->configuredUploadsPath();

        if ($uploadsPath !== null && ! is_dir($uploadsPath)) {
            $this->error("Uploads-map niet gevonden: {$uploadsPath}");

            return self::FAILURE;
        }

        $client = new WordPressClient($url);
        $mediaImporter = $this->option('without-media') ? null : new MediaImporter($client, $uploadsPath);
        $importer = new WordPressImporter($client, new ElementorPageParser, $mediaImporter);

        $this->info("Importeren vanaf {$url}");

        try {
            $summary = $importer->import(fn (string $message) => $this->line("  {$message}"));
        } catch (RequestException $exception) {
            $this->error("WordPress gaf een fout: {$exception->getMessage()}");

            return self::FAILURE;
        }

        $this->table(['Categorieën', 'Projecten', 'Diensten', 'Afbeeldingen'], [[
            $summary->categories,
            $summary->projects,
            $summary->services,
            $summary->images,
        ]]);

        foreach ($summary->warnings as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }

    private function stringOption(string $name): ?string
    {
        $value = $this->option($name);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function configuredUploadsPath(): ?string
    {
        $path = config('services.wordpress.uploads_path');

        return is_string($path) && $path !== '' ? $path : null;
    }
}
