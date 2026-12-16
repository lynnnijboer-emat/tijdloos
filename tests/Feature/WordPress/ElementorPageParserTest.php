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
        ->and($page->image?->mediaId)->toBe(3001)
        ->and($page->detailsHeading)->toBeNull()
        ->and($page->details)->toBeNull()
        ->and($page->priceTitle)->toBeNull()
        ->and($page->price)->toBeNull()
        ->and($page->priceFeatures)->toBe([]);
});

test('it extracts the details section and price table of a service page', function () {
    $html = elementorPage(
        elementorWidget('heading', '<h2 class="elementor-heading-title">Plattegrondscan</h2>')
            .elementorWidget('text-editor', '<p>Twijfel je over je plattegrond?</p>')
            .elementorWidget('heading', '<h2 class="elementor-heading-title">Wat houdt de Plattegrond Scan in?</h2>')
            .elementorWidget('text-editor', '<p>Ik kijk met een frisse blik.</p><p>Zo voorkom je fouten.</p>')
            .elementorWidget('button', '<a href="/contact/">Plan je Plattegrond Scan</a>')
            .elementorWidget('heading', '<h3 class="elementor-heading-title">Wat je kunt verwachten:</h3>')
            .elementorWidget('price-table', '<div class="elementor-price-table">'
                .'<div class="elementor-price-table__header"><h3 class="elementor-price-table__heading"> Plattegrond scan</h3>'
                .'<span class="elementor-price-table__subheading"> Eenmalige check, blijvend resultaat </span></div>'
                .'<div class="elementor-price-table__price"><span class="elementor-price-table__currency">€</span>'
                .'<span class="elementor-price-table__integer-part"> 1.250 </span>'
                .'<span class="elementor-price-table__fractional-part">50</span></div>'
                .'<ul class="elementor-price-table__features-list">'
                .'<li><div class="elementor-price-table__feature-inner"><svg></svg><span> Persoonlijk en eerlijk advies </span></div></li>'
                .'<li><div class="elementor-price-table__feature-inner"><svg></svg><span> Voorkom kostbare fouten achteraf </span></div></li>'
                .'</ul></div>'),
    );

    $page = (new ElementorPageParser)->parseService($html);

    expect($page->description)->toBe('<p>Twijfel je over je plattegrond?</p>')
        ->and($page->detailsHeading)->toBe('Wat houdt de Plattegrond Scan in?')
        ->and($page->details)->toBe('<p>Ik kijk met een frisse blik.</p><p>Zo voorkom je fouten.</p>')
        ->and($page->priceTitle)->toBe('Plattegrond scan')
        ->and($page->priceSubtitle)->toBe('Eenmalige check, blijvend resultaat')
        ->and($page->price)->toBe('1250.50')
        ->and($page->priceFeatures)->toBe(['Persoonlijk en eerlijk advies', 'Voorkom kostbare fouten achteraf']);
});

test('a text block without its own heading is not taken as the details section', function () {
    $html = elementorPage(
        elementorWidget('heading', '<h2 class="elementor-heading-title">Totaal advies</h2>')
            .elementorWidget('text-editor', '<p>Intro</p>')
            .elementorWidget('image', '<img class="wp-image-3001" src="/a.jpg" alt="">')
            .elementorWidget('text-editor', '<p>Losse tekst</p>'),
    );

    $page = (new ElementorPageParser)->parseService($html);

    expect($page->detailsHeading)->toBeNull()
        ->and($page->details)->toBeNull();
});

test('it returns empty results when the page has no single template', function () {
    $page = (new ElementorPageParser)->parseProject('<html><body><p>Geen Elementor</p></body></html>');

    expect($page->content)->toBeNull()
        ->and($page->images)->toBe([]);
});

test('it reads the place under each project card of a portfolio loop grid', function () {
    $card = fn (string $href, string $title, string $place): string => '<div data-elementor-type="loop-item" class="e-loop-item">'
        .'<a class="elementor-cta" href="'.$href.'"><div class="elementor-cta__content">'
        .'<h2 class="elementor-cta__title">'.$title.'</h2>'
        .($place !== '' ? '<span class="elementor-cta__description"> '.$place.' </span>' : '')
        .'</div></a></div>';

    $html = elementorPage('', $card('https://wp.test/interieurontwerp-borne/', 'Interieurontwerp Borne', 'Enschede')
        .$card('https://wp.test/verbouwing-oldenzaal/', 'Verbouwing Oldenzaal', 'Oldenzaal')
        .$card('https://wp.test/zonder-plaats/', 'Zonder plaats', ''));

    expect((new ElementorPageParser)->parseLoopCardDescriptions($html))->toBe([
        'interieurontwerp-borne' => 'Enschede',
        'verbouwing-oldenzaal' => 'Oldenzaal',
    ]);
});
