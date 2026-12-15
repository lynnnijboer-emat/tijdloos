<?php

use App\Services\WordPress\ElementorPageParser;

function elementorWidget(string $type, string $html): string
{
    return '<div class="elementor-element elementor-widget-'.$type.'" data-widget_type="'.$type.'.default">'
        .'<div class="elementor-widget-container">'.$html.'</div></div>';
}

function elementorPage(string $singleTemplate, string $loopItems = ''): string
{
    return '<html><body>'
        .'<div data-elementor-type="header" data-elementor-id="80">'
        .elementorWidget('image', '<img class="wp-image-4504" src="/logo.png" alt="Logo">')
        .'</div>'
        .'<div data-elementor-type="single-page" data-elementor-id="1590">'.$singleTemplate.$loopItems.'</div>'
        .'<div data-elementor-type="footer" data-elementor-id="310">'
        .elementorWidget('text-editor', '<p>Footer tekst</p>')
        .'</div>'
        .'</body></html>';
}

test('it extracts the content and gallery of a project page', function () {
    $html = elementorPage(
        elementorWidget('theme-post-title', '<h2>Verbouwing Oldenzaal</h2>')
        .elementorWidget('text-editor', '<p>Meer ruimte &amp; sfeer.</p>')
        .elementorWidget('button', '<a href="/contact/"><img class="wp-image-99" src="data:image/gif;base64,R0" alt="icoon">Plan een kennismaking</a>')
        .elementorWidget('image', '<img class="attachment-full wp-image-4416" src="data:image/gif;base64,R0" data-src="/a.jpg" alt="Woonkamer">')
        .elementorWidget('image', '<img class="attachment-large wp-image-4416" src="/a-1024x577.jpg" alt="Woonkamer">')
        .elementorWidget('image', '<img class="attachment-large wp-image-4414" src="/b-1024x577.jpg" alt="">'),
    );

    $page = (new ElementorPageParser)->parseProject($html);

    expect($page->content)->toBe('<p>Meer ruimte &amp; sfeer.</p>')
        ->and($page->images)->toHaveCount(2)
        ->and($page->images[0]->mediaId)->toBe(4416)
        ->and($page->images[0]->alt)->toBe('Woonkamer')
        ->and($page->images[1]->mediaId)->toBe(4414)
        ->and($page->images[1]->alt)->toBeNull();
});

test('it extracts the description, lists and image of a service page while ignoring loop items', function () {
    $iconList = fn (array $items): string => '<ul>'.implode('', array_map(
        fn (string $item): string => '<li><span class="elementor-icon-list-text">'.$item.'</span></li>',
        $items,
    )).'</ul>';

    $html = elementorPage(
        elementorWidget('heading', '<h2 class="elementor-heading-title">Advies aan huis</h2>')
            .elementorWidget('text-editor', '<p>In twee uur tijd antwoorden op al je interieurvragen.</p>')
            .elementorWidget('heading', '<h3 class="elementor-heading-title">Wat je kunt verwachten;</h3>')
            .elementorWidget('icon-list', $iconList(['Mis je kleur?', 'Twijfel je over de indeling?']))
            .elementorWidget('image', '<img class="wp-image-3001" src="/portret.jpg" alt="Portret">')
            .elementorWidget('heading', '<h3 class="elementor-heading-title">Eigenschappen</h3>')
            .elementorWidget('icon-list', $iconList(['2 uur advies aan huis', 'Kleur- en materiaaladvies'])),
        '<div data-elementor-type="loop-item" data-elementor-id="1267">'
            .elementorWidget('text-editor', '<p>Andere dienst</p>')
            .elementorWidget('image', '<img class="wp-image-5000" src="/ander.jpg" alt="">')
            .'</div>',
    );

    $page = (new ElementorPageParser)->parseService($html);

    expect($page->description)->toBe('<p>In twee uur tijd antwoorden op al je interieurvragen.</p>')
        ->and($page->expectations)->toBe(['Mis je kleur?', 'Twijfel je over de indeling?'])
        ->and($page->features)->toBe(['2 uur advies aan huis', 'Kleur- en materiaaladvies'])
        ->and($page->image?->mediaId)->toBe(3001);
});

test('it returns empty results when the page has no single template', function () {
    $page = (new ElementorPageParser)->parseProject('<html><body><p>Geen Elementor</p></body></html>');

    expect($page->content)->toBeNull()
        ->and($page->images)->toBe([]);
});
