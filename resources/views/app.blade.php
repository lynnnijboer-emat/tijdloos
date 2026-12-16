<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Turn on scroll reveal animations (resources/js/lib/reveal.ts) before the first paint, unless the
             visitor prefers reduced motion. If the app has not started within 3 seconds, show everything. --}}
        <script>
            (function() {
                const html = document.documentElement;

                if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return;
                }

                html.classList.add('reveal-enabled');

                window.setTimeout(function() {
                    if (!html.hasAttribute('data-reveal-ready')) {
                        html.classList.remove('reveal-enabled');
                    }
                }, 3000);
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        @php($meta = (isset($seo) && $seo instanceof \App\Services\SeoMeta ? $seo : \App\Services\SeoMeta::forPage($page))->resolve())
        <title data-inertia>{{ $meta['title'] }}</title>
        <meta name="description" content="{{ $meta['description'] }}">
        <link rel="canonical" href="{{ $meta['canonical'] }}">
        <meta property="og:site_name" content="{{ $meta['site_name'] }}">
        <meta property="og:locale" content="{{ $meta['locale'] }}">
        <meta property="og:type" content="{{ $meta['type'] }}">
        <meta property="og:title" content="{{ $meta['title'] }}">
        <meta property="og:description" content="{{ $meta['description'] }}">
        <meta property="og:url" content="{{ $meta['canonical'] }}">
        <meta property="og:image" content="{{ $meta['image'] }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $meta['title'] }}">
        <meta name="twitter:description" content="{{ $meta['description'] }}">
        <meta name="twitter:image" content="{{ $meta['image'] }}">
        <script type="application/ld+json">{!! \App\Services\StructuredData::render($page, request()->route()) !!}</script>

        {{-- FAQPage structured data for pages with frequently asked questions (App\Services\FaqPageSchema). --}}
        @if(isset($faqSchema) && is_array($faqSchema))
            <script type="application/ld+json">{!! \App\Services\FaqPageSchema::toJson($faqSchema) !!}</script>
        @endif

        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
        <link rel="icon" href="/favicon.ico" sizes="any">

        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        {{-- Like @inertiaHead, but without the SSR title: the title above stays the only one. --}}
        {!! \App\Services\SsrHead::withoutTitle($page) !!}
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
