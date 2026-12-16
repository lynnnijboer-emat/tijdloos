<?php

namespace App\Services;

/**
 * Builds schema.org FAQPage structured data, rendered as its own JSON-LD block in the root Blade view.
 */
final class FaqPageSchema
{
    /**
     * The FAQPage JSON-LD data for the given questions, or null when there are none.
     *
     * @param  list<array{question: string, answer: string}>  $faqs
     * @return array{'@context': string, '@type': string, mainEntity: list<array{'@type': string, name: string, acceptedAnswer: array{'@type': string, text: string}}>}|null
     */
    public static function from(array $faqs): ?array
    {
        if ($faqs === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq): array => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq['answer'],
                ],
            ], $faqs),
        ];
    }

    /**
     * Encode the data for a `<script type="application/ld+json">` element; `<`, `>` and `&` are escaped
     * so the content can never close the script element.
     *
     * @param  array<string, mixed>  $schema
     */
    public static function toJson(array $schema): string
    {
        return json_encode(
            $schema,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR,
        );
    }
}
