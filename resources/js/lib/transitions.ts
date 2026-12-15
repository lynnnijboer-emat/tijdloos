/**
 * Class sets for Vue's `<Transition>` (bind them with `v-bind`), shared by menus and overlays.
 *
 * Every class that animates sits behind `motion-safe:`, so visitors who prefer reduced motion
 * get no transition and Vue switches instantly. Leaving elements get `pointer-events-none`, so a
 * panel that is fading out can no longer be clicked.
 */
export type TransitionClasses = {
    enterActiveClass: string;
    enterFromClass: string;
    enterToClass?: string;
    leaveActiveClass: string;
    leaveFromClass?: string;
    leaveToClass: string;
    css?: boolean;
};

const enterActive = 'motion-safe:transition motion-safe:duration-200 motion-safe:ease-soft';
const leaveActive = 'pointer-events-none motion-safe:transition motion-safe:duration-150 motion-safe:ease-out';

/** Fade with a small downward slide, for dropdowns and the mobile menu panel. */
export const fadeSlideDown: TransitionClasses = {
    enterActiveClass: enterActive,
    enterFromClass: 'opacity-0 -translate-y-2',
    leaveActiveClass: leaveActive,
    leaveToClass: 'opacity-0 -translate-y-2',
};

/** Plain fade, for backdrops and icon or photo cross-fades. */
export const fade: TransitionClasses = {
    enterActiveClass: enterActive,
    enterFromClass: 'opacity-0',
    leaveActiveClass: leaveActive,
    leaveToClass: 'opacity-0',
};

/** Fade and grow slightly, for a photo that opens in the lightbox. */
export const fadeScale: TransitionClasses = {
    enterActiveClass: 'motion-safe:transition motion-safe:duration-250 motion-safe:ease-soft',
    enterFromClass: 'opacity-0 scale-95',
    leaveActiveClass: leaveActive,
    leaveToClass: 'opacity-0 scale-95',
};

/** Slide in from the bottom, fade out: for the cookie banner. */
export const slideUpFadeOut: TransitionClasses = {
    enterActiveClass: 'motion-safe:transition motion-safe:duration-250 motion-safe:ease-soft',
    enterFromClass: 'opacity-0 translate-y-6',
    leaveActiveClass: leaveActive,
    leaveToClass: 'opacity-0',
};

/**
 * Smoothly expands a submenu. The element needs `grid` and a single child with
 * `min-h-0 overflow-hidden`; the grid row grows from 0fr to 1fr.
 */
export const expand: TransitionClasses = {
    enterActiveClass: 'motion-safe:transition-[grid-template-rows,opacity] motion-safe:duration-200 motion-safe:ease-soft',
    enterFromClass: 'grid-rows-[0fr] opacity-0',
    enterToClass: 'grid-rows-[1fr]',
    leaveActiveClass: 'pointer-events-none motion-safe:transition-[grid-template-rows,opacity] motion-safe:duration-150 motion-safe:ease-out',
    leaveFromClass: 'grid-rows-[1fr]',
    leaveToClass: 'grid-rows-[0fr] opacity-0',
};

/**
 * Turns the CSS transition off while `isInstant` is true, so a panel disappears at once
 * (for example when the visitor presses Escape). Reset the flag before the panel opens again.
 */
export function instantWhen(classes: TransitionClasses, isInstant: boolean): TransitionClasses {
    return isInstant ? { ...classes, css: false } : classes;
}
