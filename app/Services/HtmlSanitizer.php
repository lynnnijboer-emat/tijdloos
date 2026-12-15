<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Reduces imported CMS markup to a small allowlist of formatting tags so it can safely be rendered with v-html.
 */
class HtmlSanitizer
{
    /**
     * @var list<string>
     */
    private const array ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'a', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'span',
    ];

    /**
     * Block-level elements that are unwrapped; whitespace is kept around their contents so words do not merge.
     *
     * @var list<string>
     */
    private const array BLOCK_TAGS = [
        'div', 'section', 'article', 'header', 'footer', 'aside', 'main', 'nav', 'figure', 'figcaption', 'h1',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'dl', 'dt', 'dd', 'pre', 'address', 'hr',
    ];

    /**
     * Elements removed together with their contents.
     *
     * @var list<string>
     */
    private const array DROPPED_TAGS = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'noscript', 'template'];

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = new DOMDocument;
        $previousSetting = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="sanitizer-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousSetting);

        $root = $document->getElementById('sanitizer-root');

        if ($root === null) {
            return '';
        }

        $this->cleanChildren($root);

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }

    private function cleanChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $parent->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tagName = strtolower($child->tagName);

            if (in_array($tagName, self::DROPPED_TAGS, true)) {
                $parent->removeChild($child);

                continue;
            }

            $this->cleanChildren($child);

            if (! in_array($tagName, self::ALLOWED_TAGS, true)) {
                $this->unwrap($child, in_array($tagName, self::BLOCK_TAGS, true));

                continue;
            }

            $this->cleanAttributes($child, $tagName);
        }
    }

    private function cleanAttributes(DOMElement $element, string $tagName): void
    {
        $href = $tagName === 'a' ? $element->getAttribute('href') : '';

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $element->removeAttribute($attribute->nodeName);
        }

        if ($tagName === 'a' && $this->isSafeUrl($href)) {
            $element->setAttribute('href', $href);
        }
    }

    private function isSafeUrl(string $url): bool
    {
        $url = trim($url);

        if ($url === '') {
            return false;
        }

        return preg_match('/^(https?:|mailto:|tel:|\/|#)/i', $url) === 1;
    }

    private function unwrap(DOMElement $element, bool $isBlock): void
    {
        $parent = $element->parentNode;
        $document = $element->ownerDocument;

        if ($parent === null || $document === null) {
            return;
        }

        if ($isBlock) {
            $parent->insertBefore($document->createTextNode(' '), $element);
            $parent->insertBefore($document->createTextNode(' '), $element->nextSibling);
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }
}
