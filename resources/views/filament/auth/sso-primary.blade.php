@php
    use DutchCodingCompany\FilamentSocialite\FilamentSocialitePlugin;
    use DutchCodingCompany\FilamentSocialite\Provider;

    $plugin = FilamentSocialitePlugin::current();
    $visibleProviders = array_filter($plugin->getProviders(), fn (Provider $provider) => $provider->isVisible());
    $socialiteRoute = $plugin->getRoute();
    $loginError = session()->pull('filament-socialite-login-error');
@endphp

<style>
    body:not(.show-password-login) form.fi-sc-form { display: none; }
</style>

<div
    class="flex flex-col gap-y-4"
    x-data="{
        showPasswordLogin: document.body.classList.contains('show-password-login'),
        toggle() {
            this.showPasswordLogin = !this.showPasswordLogin;
            document.body.classList.toggle('show-password-login', this.showPasswordLogin);
        },
    }"
>
    @if ($loginError)
        <p class="text-sm text-danger-600 dark:text-danger-400">
            {{ __($loginError) }}
        </p>
    @endif

    @foreach ($visibleProviders as $key => $provider)
        <div class="fi-ac fi-width-full">
            <x-filament::button
                :color="$provider->getColor()"
                :icon="$provider->getIcon()"
                size="lg"
                tag="a"
                :href="route($socialiteRoute, $key)"
                :spa-mode="false"
            >
                {{ $provider->getLabel() }}
            </x-filament::button>
        </div>
    @endforeach

    <button
        type="button"
        @click="toggle()"
        :aria-expanded="showPasswordLogin ? 'true' : 'false'"
        style="margin-top: 1.25rem; display: flex; width: 100%; align-items: center; gap: 0.75rem; font-size: 0.875rem; color: rgb(107 114 128); background: transparent; border: 0; padding: 0; cursor: pointer;"
        onmouseover="this.style.color='rgb(55 65 81)'"
        onmouseout="this.style.color='rgb(107 114 128)'"
    >
        <span style="flex: 1; height: 1px; background-color: rgb(229 231 235);"></span>
        <span style="display: inline-flex; align-items: center; gap: 0.375rem; font-weight: 500;">
            <span x-show="!showPasswordLogin">{{ __('filament-socialite::auth.login-via') }}</span>
            <span x-show="showPasswordLogin" x-cloak>{{ __('Hide email and password') }}</span>
            <svg
                xmlns="http://www.w3.org/2000/svg"
                width="14"
                height="14"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="2.5"
                stroke="currentColor"
                aria-hidden="true"
                style="transition: transform 200ms;"
                :style="showPasswordLogin && 'transform: rotate(180deg); transition: transform 200ms;'"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
            </svg>
        </span>
        <span style="flex: 1; height: 1px; background-color: rgb(229 231 235);"></span>
    </button>
</div>
