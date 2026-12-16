<?php

function componentSource(string $path): string
{
    return file_get_contents(resource_path("js/{$path}"));
}

test('every shared transition is skipped for reduced motion and leaves without catching clicks', function () {
    $source = componentSource('lib/transitions.ts');

    preg_match_all("/enterActiveClass: '([^']*)'|enterActive = '([^']*)'/", $source, $enterMatches);
    preg_match_all("/leaveActiveClass: '([^']*)'|leaveActive = '([^']*)'/", $source, $leaveMatches);

    $enterClasses = array_filter([...$enterMatches[1], ...$enterMatches[2]]);
    $leaveClasses = array_filter([...$leaveMatches[1], ...$leaveMatches[2]]);

    expect($enterClasses)->not->toBeEmpty()
        ->and($leaveClasses)->not->toBeEmpty();

    foreach ([...$enterClasses, ...$leaveClasses] as $classes) {
        $animatingClasses = array_filter(
            explode(' ', $classes),
            fn (string $class): bool => $class !== 'pointer-events-none',
        );

        foreach ($animatingClasses as $class) {
            expect($class)->toStartWith('motion-safe:');
        }
    }

    foreach ($leaveClasses as $classes) {
        expect($classes)->toContain('pointer-events-none');
    }

    expect($source)->toContain('{ ...classes, css: false }');
});

test('the header menus open and close with a transition', function () {
    $layoutSource = componentSource('layouts/PublicLayout.vue');

    expect($layoutSource)
        ->toContain('<Transition v-if="item.children" v-bind="instantWhen(fadeSlideDown, isClosingDesktopSubmenuInstantly)">')
        ->toContain('<ul v-show="isDesktopSubmenuOpen(item.title)"')
        ->toContain('<Transition v-bind="fadeSlideDown">')
        ->toContain('<nav v-show="isMobileMenuOpen" id="mobile-menu"')
        ->toContain('<Transition v-if="item.children" v-bind="expand">')
        ->toContain('<Transition v-bind="fade">')
        ->not->toContain('group-hover:block')
        ->not->toContain('group-focus-within:block');
});

test('the desktop submenu keeps hover, focus, click, aria-expanded and an instant escape', function () {
    $layoutSource = componentSource('layouts/PublicLayout.vue');

    expect($layoutSource)
        ->toContain('@mouseenter="item.children && hoverDesktopSubmenu(item.title)"')
        ->toContain('@focusin="item.children && openDesktopSubmenuOnFocus($event, item.title)"')
        ->toContain("matches(':focus-visible')")
        ->toContain('if (openDesktopSubmenu.value === title) {')
        ->toContain("document.addEventListener('pointerdown', closeDesktopSubmenuOnPointerDownOutside)")
        ->toContain("document.removeEventListener('pointerdown', closeDesktopSubmenuOnPointerDownOutside)")
        ->toContain('@focusout="closeDesktopSubmenuOnFocusOut"')
        ->toContain('@keydown.esc="closeDesktopSubmenuInstantly"')
        ->toContain(':aria-expanded="isDesktopSubmenuOpen(item.title)"')
        ->toContain('@click="toggleDesktopSubmenu(item.title)"')
        ->toContain(':aria-expanded="isMobileMenuOpen"')
        ->toContain(':aria-expanded="openMobileSubmenus.includes(item.title)"');
});

test('the mobile menu is a full-screen sheet with logo, contact button and escape to close', function () {
    $layoutSource = componentSource('layouts/PublicLayout.vue');

    expect($layoutSource)
        ->toContain('class="fixed inset-0 z-45 flex flex-col overflow-y-auto bg-sand')
        ->toContain('<img src="/images/logo-mark.png" alt="Tijdloos Thuis" class="size-10"')
        ->toContain("document.documentElement.classList.toggle('overflow-hidden', isOpen)")
        ->toContain("document.documentElement.classList.remove('overflow-hidden')")
        ->toContain("document.addEventListener('keydown', closeMobileMenuOnEscape)")
        ->toContain("document.removeEventListener('keydown', closeMobileMenuOnEscape)")
        ->toContain('mobileMenuButton.value?.focus()')
        ->toMatch('/v-if="mobileContactLink"[^>]*class="[^"]*\\bbtn\\b[^"]*\\bbtn-primary\\b[^"]*"/')
        ->toContain('v-for="item in mobileLinks"');
});

test('the menu link colors fade when the header leaves the dark hero', function () {
    $layoutSource = componentSource('layouts/PublicLayout.vue');

    expect(substr_count($layoutSource, 'transition-colors duration-300 ease-soft motion-reduce:transition-none'))->toBe(2);
});

test('the lightbox fades in, cross-fades photos and closes at once on escape', function () {
    $lightboxSource = componentSource('components/ImageLightbox.vue');

    expect($lightboxSource)
        ->toContain('<Transition v-bind="instantWhen(fade, isClosingInstantly)">')
        ->toContain('<Transition v-bind="fadeScale" appear>')
        ->toContain(':key="activeImage.id"')
        ->toContain("case 'Escape':\n            event.preventDefault();\n            isClosingInstantly.value = true;\n            close();")
        ->and(substr_count($lightboxSource, '<ResponsiveImage'))->toBe(1);
});

test('the cookie banner and whatsapp button have a transition', function () {
    expect(componentSource('components/CookieConsentBanner.vue'))
        ->toContain('<Transition v-bind="slideUpFadeOut" @before-leave="makeInert">')
        ->toContain("element.setAttribute('inert', '');")
        ->and(componentSource('components/WhatsAppButton.vue'))
        ->toContain('<Transition v-bind="fade">')
        ->toContain('hasMounted.value = true;');
});
