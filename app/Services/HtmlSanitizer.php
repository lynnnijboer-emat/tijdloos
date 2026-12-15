<?php

namespace App\Services;

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Str;

/**
 * Strips active content from trusted-but-imported HTML (such as WordPress
 * post content) so it can safely be rendered with v-html.
 */
class HtmlSanitizer
{
    /**
     * Elements that are removed together with their contents.
     *
     * @var list<string>
     */
    private const array REMOVED_ELEMENTS = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet',
        'form', 'input', 'button', 'textarea', 'select', 'option',
        'link', 'meta', 'base', 'template', 'svg', 'math', 'noscript',
    ];

    /**
     * Attributes that may contain a URL.
     *
     * @var list<string>
     */
    private const array URL_ATTRIBUTES = ['href', 'src', 'srcset', 'action', 'formaction', 'xlink:href', 'poster', 'data'];

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = HTMLDocument::createFromString(
            '<!DOCTYPE html><html><body>'.$html.'</body></html>',
            LIBXML_NOERROR,
        );

        $body = $document->body;

        if ($body === null) {
            return '';
        }

        foreach ($body->querySelectorAll(implode(',', self::REMOVED_ELEMENTS)) as $element) {
            $element->remove();
        }

        foreach ($body->querySelectorAll('*') as $element) {
            $this->sanitizeAttributes($element);
        }

        return trim($body->innerHTML);
    }

    private function sanitizeAttributes(Element $element): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = Str::lower($attribute->name);

            if (Str::startsWith($name, 'on')) {
                $element->removeAttribute($attribute->name);

                continue;
            }

            if (in_array($name, self::URL_ATTRIBUTES, true) && $this->isUnsafeUrl($attribute->value, in_array($name, ['src', 'srcset'], true))) {
                $element->removeAttribute($attribute->name);
            }
        }

        if ($element->localName === 'a' && Str::lower((string) $element->getAttribute('target')) === '_blank') {
            $relTokens = preg_split('/\s+/', Str::lower(trim((string) $element->getAttribute('rel'))), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            $element->setAttribute('rel', implode(' ', array_unique([...$relTokens, 'noopener', 'noreferrer'])));
        }
    }

    /**
     * Inline raster images (data:image/...) are only allowed where they are loaded as an image.
     */
    private function isUnsafeUrl(string $value, bool $isImageSource): bool
    {
        $normalized = Str::lower((string) preg_replace('/[\x00-\x20]+/', '', html_entity_decode($value)));

        if (Str::startsWith($normalized, ['javascript:', 'vbscript:'])) {
            return true;
        }

        if (! Str::startsWith($normalized, 'data:')) {
            return false;
        }

        return ! $isImageSource
            || ! Str::startsWith($normalized, 'data:image/')
            || Str::startsWith($normalized, 'data:image/svg');
    }
}
