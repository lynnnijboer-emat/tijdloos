<?php

namespace App\Services\WordPress;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Reads public content from a WordPress site through its REST API.
 */
class WordPressClient
{
    private const int PER_PAGE = 100;

    public function __construct(private readonly string $baseUrl) {}

    /**
     * Fetch every item of a REST collection, following pagination.
     *
     * @param  array<string, scalar>  $query
     * @return list<array<string, mixed>>
     */
    public function collection(string $endpoint, array $query = []): array
    {
        $items = [];
        $page = 1;

        do {
            $response = $this->request()
                ->get($this->apiUrl($endpoint), [...$query, 'per_page' => self::PER_PAGE, 'page' => $page])
                ->throw();

            /** @var list<array<string, mixed>> $pageItems */
            $pageItems = $response->json();
            $items = [...$items, ...$pageItems];
            $totalPages = (int) ($response->header('X-WP-TotalPages') ?: 1);
            $page++;
        } while ($page <= $totalPages);

        return $items;
    }

    /**
     * Fetch a single media item, or null when it is missing or not public.
     *
     * @return array{source_url: string, alt_text: string}|null
     */
    public function media(int $mediaId): ?array
    {
        $response = $this->request()->get($this->apiUrl("media/{$mediaId}"), ['_fields' => 'source_url,alt_text']);

        if (! $response->successful() || ! is_string($response->json('source_url'))) {
            return null;
        }

        return [
            'source_url' => $response->json('source_url'),
            'alt_text' => (string) $response->json('alt_text', ''),
        ];
    }

    public function html(string $url): string
    {
        return $this->request()->get($url)->throw()->body();
    }

    /**
     * Fetch the HTML of a page on the site, by its path.
     */
    public function pageHtml(string $path): string
    {
        return $this->html(rtrim($this->baseUrl, '/').'/'.ltrim($path, '/'));
    }

    private function apiUrl(string $endpoint): string
    {
        return rtrim($this->baseUrl, '/').'/wp-json/wp/v2/'.ltrim($endpoint, '/');
    }

    private function request(): PendingRequest
    {
        return Http::withUserAgent('Tijdloos importer')
            ->acceptJson()
            ->timeout(30)
            ->retry(2, 500, throw: false);
    }
}
