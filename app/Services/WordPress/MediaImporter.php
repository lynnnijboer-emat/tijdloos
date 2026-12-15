<?php

namespace App\Services\WordPress;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Copies WordPress media to the public disk, preferring a local copy of wp-content/uploads over downloading.
 */
class MediaImporter
{
    public const string DIRECTORY = 'wordpress';

    /**
     * @var array<int, array{path: string, alt: string|null}|null>
     */
    private array $resolved = [];

    public function __construct(
        private readonly WordPressClient $client,
        private readonly ?string $localUploadsPath = null,
        private readonly string $disk = 'public',
    ) {}

    /**
     * Store a media item and return its path on the disk with its alt text, or null when it cannot be found.
     *
     * @return array{path: string, alt: string|null}|null
     */
    public function import(int $mediaId): ?array
    {
        if (array_key_exists($mediaId, $this->resolved)) {
            return $this->resolved[$mediaId];
        }

        $media = $this->client->media($mediaId);

        if ($media === null) {
            return $this->resolved[$mediaId] = null;
        }

        $path = $this->store($media['source_url']);

        return $this->resolved[$mediaId] = $path === null ? null : [
            'path' => $path,
            'alt' => $media['alt_text'] === '' ? null : $media['alt_text'],
        ];
    }

    private function store(string $sourceUrl): ?string
    {
        $relativePath = Str::contains($sourceUrl, '/wp-content/uploads/')
            ? Str::after($sourceUrl, '/wp-content/uploads/')
            : basename((string) parse_url($sourceUrl, PHP_URL_PATH));
        $relativePath = rawurldecode($relativePath);
        $targetPath = self::DIRECTORY.'/'.$relativePath;
        $disk = Storage::disk($this->disk);

        if ($disk->exists($targetPath)) {
            return $targetPath;
        }

        $localFile = $this->localUploadsPath === null
            ? null
            : rtrim($this->localUploadsPath, '/').'/'.$relativePath;

        if ($localFile !== null && is_file($localFile)) {
            $stream = fopen($localFile, 'rb');

            if ($stream !== false) {
                $disk->writeStream($targetPath, $stream);
                fclose($stream);

                return $targetPath;
            }
        }

        $response = Http::timeout(60)->get($sourceUrl);

        if (! $response->successful()) {
            return null;
        }

        $disk->put($targetPath, $response->body());

        return $targetPath;
    }
}
