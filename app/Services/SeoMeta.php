<?php

namespace App\Services;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Page-level SEO data rendered server-side in the root Blade view, so crawlers and social previews see it
 * without running JavaScript. Missing values fall back to the site-wide defaults in config/seo.php.
 */
final readonly class SeoMeta
{
    /**
     * Maximum length of a generated meta description.
     */
    public const int DESCRIPTION_LENGTH = 155;

    /**
     * @param  string|null  $title  Page title without the site name, or null for the homepage title.
     * @param  string|null  $image  Absolute URL, or a path relative to the public folder.
     * @param  string|null  $canonical  Absolute URL; defaults to the current URL without query string.
     */
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?string $image = null,
        public ?string $canonical = null,
        public string $type = 'website',
    ) {}

    /**
     * Build SEO data for a page that did not provide any, using its "title" prop when present.
     *
     * @param  array<string, mixed>  $page
     */
    public static function forPage(array $page): self
    {
        $props = is_array($page['props'] ?? null) ? $page['props'] : [];
        $title = $props['title'] ?? null;

        return new self(title: is_string($title) && $title !== '' ? $title : null);
    }

    /**
     * Turn (sanitized) HTML into a plain-text description of at most ~155 characters, cut on a word boundary.
     */
    public static function excerpt(?string $html, int $limit = self::DESCRIPTION_LENGTH): ?string
    {
        if ($html === null) {
            return null;
        }

        $text = strip_tags(str_replace('<', ' <', $html));
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? '');

        if ($text === '') {
            return null;
        }

        return Str::limit($text, $limit, '…', preserveWords: true);
    }

    /**
     * The values rendered in the document head, with site-wide defaults applied.
     *
     * @return array{title: string, description: string, image: string, canonical: string, type: string, site_name: string, locale: string}
     */
    public function resolve(): array
    {
        $siteName = self::siteName();

        return [
            'title' => $this->title !== null
                ? "{$this->title} - {$siteName}"
                : "{$siteName} - ".self::tagline(),
            'description' => $this->description ?? self::configString('seo.description'),
            'image' => URL::to($this->image ?? self::configString('seo.image')),
            'canonical' => $this->canonical ?? URL::current(),
            'type' => $this->type,
            'site_name' => $siteName,
            'locale' => self::configString('seo.locale'),
        ];
    }

    public static function siteName(): string
    {
        return self::configString('seo.site_name');
    }

    public static function tagline(): string
    {
        return self::configString('seo.tagline');
    }

    private static function configString(string $key): string
    {
        $value = config($key);

        return is_string($value) ? $value : '';
    }
}
