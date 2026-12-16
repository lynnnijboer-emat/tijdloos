<?php

use App\Enums\ServiceAudience;
use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use App\Services\SeoMeta;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * Extract the head tags rendered by the server from the raw HTML response.
 *
 * @return array{title: string|null, canonical: string|null, meta: array<string, string>}
 */
function seoServerHead(string $html): array
{
    $document = new DOMDocument;
    libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();

    $meta = [];

    foreach ($document->getElementsByTagName('meta') as $element) {
        $key = $element->getAttribute('property') ?: $element->getAttribute('name');

        if ($key !== '') {
            $meta[$key] = $element->getAttribute('content');
        }
    }

    $canonical = null;

    foreach ($document->getElementsByTagName('link') as $element) {
        if ($element->getAttribute('rel') === 'canonical') {
            $canonical = $element->getAttribute('href');
        }
    }

    return [
        'title' => $document->getElementsByTagName('title')->item(0)?->textContent,
        'canonical' => $canonical,
        'meta' => $meta,
    ];
}

test('the homepage html contains the site-wide meta tags', function () {
    $head = seoServerHead($this->get(route('home'))->assertOk()->getContent());

    expect($head['title'])->toBe('Tijdloos Thuis - Interieurontwerp advies & styling')
        ->and($head['canonical'])->toBe(route('home'))
        ->and($head['meta'])->toMatchArray([
            'description' => config('seo.description'),
            'og:site_name' => 'Tijdloos Thuis',
            'og:type' => 'website',
            'og:title' => 'Tijdloos Thuis - Interieurontwerp advies & styling',
            'og:description' => config('seo.description'),
            'og:url' => route('home'),
            'og:image' => url('images/home/hero.jpg'),
            'twitter:card' => 'summary_large_image',
            'twitter:image' => url('images/home/hero.jpg'),
        ]);
});

test('a project page html contains its own title, description, cover image and canonical url', function () {
    $project = Project::factory()->create([
        'title' => 'Verbouwing Oldenzaal',
        'slug' => 'verbouwing-oldenzaal',
        'content' => '<h2>Meer ruimte</h2><p>Een lichte woonkamer &amp; een&nbsp;open keuken.</p><script>alert(1)</script>',
        'cover_image_path' => 'wordpress/cover.jpg',
    ]);

    $head = seoServerHead($this->get(route('portfolio.show', $project))->assertOk()->getContent());

    expect($head['title'])->toBe('Verbouwing Oldenzaal - Tijdloos Thuis')
        ->and($head['canonical'])->toBe(route('portfolio.show', $project))
        ->and($head['meta'])->toMatchArray([
            'description' => 'Meer ruimte Een lichte woonkamer & een open keuken.',
            'og:type' => 'article',
            'og:title' => 'Verbouwing Oldenzaal - Tijdloos Thuis',
            'og:description' => 'Meer ruimte Een lichte woonkamer & een open keuken.',
            'og:url' => route('portfolio.show', $project),
            'og:image' => Storage::disk('public')->url('wordpress/cover.jpg'),
            'twitter:image' => Storage::disk('public')->url('wordpress/cover.jpg'),
        ]);
});

test('a project without content or cover image falls back to a generated description and the default image', function () {
    $project = Project::factory()->create(['title' => 'Kantoor Hengelo', 'content' => null]);

    $head = seoServerHead($this->get(route('portfolio.show', $project))->getContent());

    expect($head['meta']['description'])->toBe('Kantoor Hengelo: een interieurproject van Tijdloos Thuis.')
        ->and($head['meta']['og:image'])->toBe(url('images/home/hero.jpg'));
});

test('a service page html contains its own title, description, image and canonical url', function () {
    $service = Service::factory()->create([
        'title' => 'Advies aan huis',
        'slug' => 'advies-aan-huis',
        'description' => '<p>'.str_repeat('Persoonlijk interieuradvies bij jou thuis. ', 10).'</p>',
        'image_path' => 'services/advies.jpg',
    ]);

    $head = seoServerHead($this->get(route('services.show', $service))->assertOk()->getContent());

    expect($head['title'])->toBe('Advies aan huis - Tijdloos Thuis')
        ->and($head['canonical'])->toBe(route('services.show', $service))
        ->and($head['meta']['description'])->toStartWith('Persoonlijk interieuradvies bij jou thuis.')
        ->and($head['meta']['description'])->toEndWith('…')
        ->and(mb_strlen($head['meta']['description']))->toBeLessThanOrEqual(SeoMeta::DESCRIPTION_LENGTH + 1)
        ->and($head['meta']['og:image'])->toBe(Storage::disk('public')->url('services/advies.jpg'));
});

test('overview pages have unique titles and descriptions', function (string $routeName, array $parameters, string $title) {
    $head = seoServerHead($this->get(route($routeName, $parameters))->assertOk()->getContent());

    expect($head['title'])->toBe($title)
        ->and($head['canonical'])->toBe(route($routeName, $parameters))
        ->and($head['meta']['description'])->not->toBe(config('seo.description'));
})->with([
    'portfolio' => ['portfolio.index', [], 'Portfolio - Tijdloos Thuis'],
    'services' => ['services.index', [], 'Diensten - Tijdloos Thuis'],
    'private package' => ['services.audience', ['audience' => ServiceAudience::Private], 'Diensten Particulier - Tijdloos Thuis'],
    'business package' => ['services.audience', ['audience' => ServiceAudience::Business], 'Diensten Zakelijk - Tijdloos Thuis'],
]);

test('the canonical url of a later portfolio page keeps the page number but drops other query parameters', function () {
    Project::factory()->count(25)->create();

    $head = seoServerHead($this->get(route('portfolio.index', ['page' => 2, 'utm_source' => 'nieuwsbrief']))->getContent());

    expect($head['canonical'])->toBe(route('portfolio.index', ['page' => 2]));
});

test('the canonical url of a filtered portfolio page keeps the category', function () {
    $category = Category::factory()->create(['slug' => 'keuken']);
    Project::factory()->count(25)->hasAttached($category)->create();

    $head = seoServerHead($this->get(route('portfolio.index', ['categorie' => 'keuken', 'page' => 2]))->getContent());

    expect($head['canonical'])->toBe(route('portfolio.index', ['categorie' => 'keuken', 'page' => 2]));
});

test('pages without seo data use their title prop', function () {
    $head = seoServerHead($this->get(route('contact'))->assertOk()->getContent());

    expect($head['title'])->toBe('Contact - Tijdloos Thuis')
        ->and($head['canonical'])->toBe(route('contact'));
});

test('meta tag values are escaped', function () {
    $project = Project::factory()->create(['title' => 'Huis "De Linde" <Ootmarsum>']);

    $response = $this->get(route('portfolio.show', $project));

    $response->assertSee('<meta property="og:title" content="Huis &quot;De Linde&quot; &lt;Ootmarsum&gt; - Tijdloos Thuis">', false);
});

test('the site name and tagline are shared with the frontend for client-side titles', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('site', ['name' => 'Tijdloos Thuis', 'tagline' => 'Interieurontwerp advies & styling'])
        );
});

test('excerpts strip markup, collapse whitespace and stay within the description length', function () {
    expect(SeoMeta::excerpt(null))->toBeNull()
        ->and(SeoMeta::excerpt('<p> </p>&nbsp;'))->toBeNull()
        ->and(SeoMeta::excerpt('<p>Een</p><p>twee&nbsp;&amp;  drie</p>'))->toBe('Een twee & drie')
        ->and(SeoMeta::excerpt(str_repeat('woord ', 50)))->toBe(rtrim(str_repeat('woord ', 26)).'…');
});

test('a project page uses the seo title, description and share image from the admin', function () {
    $project = Project::factory()->create([
        'title' => 'Verbouwing Oldenzaal',
        'content' => '<p>Een lichte woonkamer.</p>',
        'cover_image_path' => 'wordpress/cover.jpg',
        'seo_title' => 'Woonkamer verbouwen in Oldenzaal',
        'seo_description' => 'Zo werd een donkere jaren-70 woonkamer een licht en tijdloos interieur.',
        'seo_image' => 'projects/seo/delen.jpg',
    ]);

    $response = $this->get(route('portfolio.show', $project))->assertOk();
    $head = seoServerHead($response->getContent());

    expect($head['title'])->toBe('Woonkamer verbouwen in Oldenzaal - Tijdloos Thuis')
        ->and($head['meta'])->toMatchArray([
            'description' => 'Zo werd een donkere jaren-70 woonkamer een licht en tijdloos interieur.',
            'og:title' => 'Woonkamer verbouwen in Oldenzaal - Tijdloos Thuis',
            'og:description' => 'Zo werd een donkere jaren-70 woonkamer een licht en tijdloos interieur.',
            'og:image' => Storage::disk('public')->url('projects/seo/delen.jpg'),
            'twitter:image' => Storage::disk('public')->url('projects/seo/delen.jpg'),
        ]);

    $response->assertInertia(fn (Assert $page) => $page
        ->where('project.title', 'Verbouwing Oldenzaal')
        ->where('project.seoTitle', 'Woonkamer verbouwen in Oldenzaal')
    );
});

test('a service page uses the seo title, description and share image from the admin', function () {
    $service = Service::factory()->create([
        'title' => 'Advies aan huis',
        'image_path' => 'services/advies.jpg',
        'seo_title' => 'Interieuradvies aan huis in Twente',
        'seo_description' => 'Persoonlijk interieuradvies bij jou thuis, met een helder verslag.',
        'seo_image' => 'services/seo/delen.jpg',
    ]);

    $response = $this->get(route('services.show', $service))->assertOk();
    $head = seoServerHead($response->getContent());

    expect($head['title'])->toBe('Interieuradvies aan huis in Twente - Tijdloos Thuis')
        ->and($head['meta'])->toMatchArray([
            'description' => 'Persoonlijk interieuradvies bij jou thuis, met een helder verslag.',
            'og:title' => 'Interieuradvies aan huis in Twente - Tijdloos Thuis',
            'og:image' => Storage::disk('public')->url('services/seo/delen.jpg'),
        ]);

    $response->assertInertia(fn (Assert $page) => $page
        ->where('service.title', 'Advies aan huis')
        ->where('service.seo_title', 'Interieuradvies aan huis in Twente')
    );
});

test('a project page falls back to its own title, text and cover image when the seo fields are empty', function (?string $empty) {
    $project = Project::factory()->create([
        'title' => 'Verbouwing Oldenzaal',
        'content' => '<p>Een lichte woonkamer.</p>',
        'cover_image_path' => 'wordpress/cover.jpg',
        'seo_title' => $empty,
        'seo_description' => $empty,
        'seo_image' => $empty,
    ]);

    $response = $this->get(route('portfolio.show', $project))->assertOk();
    $head = seoServerHead($response->getContent());

    expect($head['title'])->toBe('Verbouwing Oldenzaal - Tijdloos Thuis')
        ->and($head['meta']['description'])->toBe('Een lichte woonkamer.')
        ->and($head['meta']['og:image'])->toBe(Storage::disk('public')->url('wordpress/cover.jpg'));

    $response->assertInertia(fn (Assert $page) => $page->where('project.seoTitle', 'Verbouwing Oldenzaal'));
})->with(['null' => [null], 'empty string' => ['']]);

test('a service page falls back to its own title, description and image when the seo fields are empty', function (?string $empty) {
    $service = Service::factory()->create([
        'title' => 'Advies aan huis',
        'description' => '<p>Persoonlijk advies.</p>',
        'image_path' => 'services/advies.jpg',
        'seo_title' => $empty,
        'seo_description' => $empty,
        'seo_image' => $empty,
    ]);

    $response = $this->get(route('services.show', $service))->assertOk();
    $head = seoServerHead($response->getContent());

    expect($head['title'])->toBe('Advies aan huis - Tijdloos Thuis')
        ->and($head['meta']['description'])->toBe('Persoonlijk advies.')
        ->and($head['meta']['og:image'])->toBe(Storage::disk('public')->url('services/advies.jpg'));

    $response->assertInertia(fn (Assert $page) => $page->where('service.seo_title', 'Advies aan huis'));
})->with(['null' => [null], 'empty string' => ['']]);
