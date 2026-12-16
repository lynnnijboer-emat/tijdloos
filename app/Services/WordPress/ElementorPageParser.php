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

    /**
     * Read the subtitle (the place) under each project card of an Elementor loop grid,
     * such as the portfolio overview. The REST API does not expose this field.
     *
     * @return array<string, string> Places keyed by the project slug.
     */
    public function parseLoopCardDescriptions(string $html): array
    {
        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $descriptions = [];

        foreach ($document->querySelectorAll('[data-elementor-type="loop-item"] a.elementor-cta') as $card) {
            $slug = basename((string) parse_url((string) $card->getAttribute('href'), PHP_URL_PATH));
            $description = $this->optionalText($card, '.elementor-cta__description');

            if ($slug !== '' && $description !== null && ! isset($descriptions[$slug])) {
                $descriptions[$slug] = $description;
            }
        }

        return $descriptions;
    }

    public function parseService(string $html): ParsedServicePage
    {
        $widgets = $this->mainWidgets($html);
        $expectations = [];
        $features = [];
        $lastHeading = '';
        $previousType = null;
        $previousHeadingText = '';
        $textEditorCount = 0;
        $detailsHeading = null;
        $details = null;
        $priceTable = null;

        foreach ($widgets as $widget) {
            $type = $this->widgetType($widget);

            if ($type === 'heading') {
                $previousHeadingText = $this->text($widget);
                $lastHeading = Str::lower($previousHeadingText);
            }

            if ($type === 'text-editor') {
                $textEditorCount++;

                if ($details === null && $textEditorCount > 1 && $previousType === 'heading') {
                    $detailsHeading = $previousHeadingText === '' ? null : $previousHeadingText;
                    $details = $this->innerHtml($widget);
                }
            }

            if ($type === 'price-table' && $priceTable === null) {
                $priceTable = $widget;
            }

            if ($type === 'icon-list') {
                $items = $this->iconListItems($widget);

                if (Str::startsWith($lastHeading, 'wat je kunt verwachten')) {
                    $expectations = $items;
                } elseif (Str::startsWith($lastHeading, 'eigenschappen')) {
                    $features = $items;
                }
            }

            $previousType = $type;
        }

        return new ParsedServicePage(
            description: $this->firstTextEditorHtml($widgets),
            expectations: $expectations,
            features: $features,
            image: $this->images($widgets)[0] ?? null,
            detailsHeading: $details === null ? null : $detailsHeading,
            details: $details,
            priceTitle: $this->optionalText($priceTable, '.elementor-price-table__heading'),
            priceSubtitle: $this->optionalText($priceTable, '.elementor-price-table__subheading'),
            price: $priceTable === null ? null : $this->price($priceTable),
            priceFeatures: $priceTable === null ? [] : $this->priceFeatures($priceTable),
        );
    }

    /**
     * Read the amount of an Elementor price table as a plain decimal string, such as "125" or "125.50".
     */
    private function price(Element $priceTable): ?string
    {
        $integerPart = $priceTable->querySelector('.elementor-price-table__integer-part');
        $digits = $integerPart === null ? '' : (string) preg_replace('/\D/', '', $this->text($integerPart));

        if ($digits === '') {
            return null;
        }

        $fractionalPart = $priceTable->querySelector('.elementor-price-table__fractional-part');
        $fraction = $fractionalPart === null ? '' : (string) preg_replace('/\D/', '', $this->text($fractionalPart));

        return $fraction === '' ? $digits : "{$digits}.{$fraction}";
    }

    /**
     * @return list<string>
     */
    private function priceFeatures(Element $priceTable): array
    {
        $items = [];

        foreach ($priceTable->querySelectorAll('.elementor-price-table__features-list li') as $item) {
            $text = $this->text($item);

            if ($text !== '') {
                $items[] = $text;
            }
        }

        return $items;
    }

    private function optionalText(?Element $container, string $selector): ?string
    {
        $element = $container?->querySelector($selector);
        $text = $element === null ? '' : $this->text($element);

        return $text === '' ? null : $text;
    }

    private function innerHtml(Element $widget): ?string
    {
        $container = $widget->querySelector('.elementor-widget-container') ?? $widget;
        $html = trim($container->innerHTML);

        return $html === '' ? null : $html;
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
                return $this->innerHtml($widget);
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
