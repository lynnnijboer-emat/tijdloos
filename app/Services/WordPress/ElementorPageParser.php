<?php

namespace App\Services\WordPress;

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Str;

/**
 * Extracts content from the rendered HTML of an Elementor single template.
 *
 * Only widgets in the main single template are read; the header, footer and
 * nested loop items (such as "other services" grids) are ignored.
 */
class ElementorPageParser
{
    public function parseProject(string $html): ParsedProjectPage
    {
        $widgets = $this->mainWidgets($html);

        return new ParsedProjectPage(
            content: $this->firstTextEditorHtml($widgets),
            images: $this->images($widgets),
        );
    }

    public function parseService(string $html): ParsedServicePage
    {
        $widgets = $this->mainWidgets($html);
        $expectations = [];
        $features = [];
        $lastHeading = '';

        foreach ($widgets as $widget) {
            $type = $this->widgetType($widget);

            if ($type === 'heading') {
                $lastHeading = Str::lower($this->text($widget));
            }

            if ($type === 'icon-list') {
                $items = $this->iconListItems($widget);

                if (Str::startsWith($lastHeading, 'wat je kunt verwachten')) {
                    $expectations = $items;
                } elseif (Str::startsWith($lastHeading, 'eigenschappen')) {
                    $features = $items;
                }
            }
        }

        return new ParsedServicePage(
            description: $this->firstTextEditorHtml($widgets),
            expectations: $expectations,
            features: $features,
            image: $this->images($widgets)[0] ?? null,
        );
    }

    /**
     * @return list<Element>
     */
    private function mainWidgets(string $html): array
    {
        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $template = $document->querySelector('[data-elementor-type^="single"]');

        if ($template === null) {
            return [];
        }

        $widgets = [];

        foreach ($template->querySelectorAll('[data-widget_type]') as $widget) {
            if ($widget->closest('[data-elementor-type="loop-item"]') === null) {
                $widgets[] = $widget;
            }
        }

        return $widgets;
    }

    private function widgetType(Element $widget): string
    {
        return Str::before((string) $widget->getAttribute('data-widget_type'), '.');
    }

    /**
     * @param  list<Element>  $widgets
     */
    private function firstTextEditorHtml(array $widgets): ?string
    {
        foreach ($widgets as $widget) {
            if ($this->widgetType($widget) === 'text-editor') {
                $container = $widget->querySelector('.elementor-widget-container') ?? $widget;
                $html = trim($container->innerHTML);

                return $html === '' ? null : $html;
            }
        }

        return null;
    }

    /**
     * Collect the WordPress media referenced by image widgets, in page order and without duplicates.
     *
     * @param  list<Element>  $widgets
     * @return list<ParsedImage>
     */
    private function images(array $widgets): array
    {
        $images = [];

        foreach ($widgets as $widget) {
            if ($this->widgetType($widget) !== 'image') {
                continue;
            }

            $image = $widget->querySelector('img');
            $mediaId = $image === null ? null : $this->mediaId($image);

            if ($image !== null && $mediaId !== null && ! isset($images[$mediaId])) {
                $alt = trim((string) $image->getAttribute('alt'));
                $images[$mediaId] = new ParsedImage($mediaId, $alt === '' ? null : $alt);
            }
        }

        return array_values($images);
    }

    private function mediaId(Element $image): ?int
    {
        if (preg_match('/\bwp-image-(\d+)\b/', (string) $image->getAttribute('class'), $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function iconListItems(Element $widget): array
    {
        $items = [];

        foreach ($widget->querySelectorAll('.elementor-icon-list-text') as $item) {
            $text = $this->text($item);

            if ($text !== '') {
                $items[] = $text;
            }
        }

        return $items;
    }

    private function text(Element $element): string
    {
        return Str::squish((string) $element->textContent);
    }
}
