<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SeoMeta;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'site' => [
                'name' => SeoMeta::siteName(),
                'tagline' => SeoMeta::tagline(),
            ],
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at?->toISOString(),
                ],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'whatsappUrl' => $this->whatsappUrl(),
            'googleTagId' => $this->googleTagId(),
        ];
    }

    /**
     * The wa.me link for the floating WhatsApp button, or null when no number is configured.
     */
    private function whatsappUrl(): ?string
    {
        $number = preg_replace(['/\D+/', '/^00/'], '', (string) config('services.whatsapp.number'));

        if ($number === null || $number === '') {
            return null;
        }

        $message = trim((string) config('services.whatsapp.message'));

        return 'https://wa.me/'.$number.($message === '' ? '' : '?text='.rawurlencode($message));
    }

    /**
     * The Google tag ID, or null when analytics is not configured (no consent banner, no tracking).
     */
    private function googleTagId(): ?string
    {
        $tagId = strtoupper(trim((string) config('services.google_tag.id')));

        return preg_match('/^[A-Z]{1,3}-[A-Z0-9]+$/', $tagId) === 1 ? $tagId : null;
    }
}
