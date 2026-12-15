<?php

namespace App\Http\Controllers;

use App\Enums\ServiceAudience;
use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Permanently redirects URLs of the old WordPress site to their new location.
 *
 * Registered as the fallback route for every HTTP method, so it only runs when no
 * real route matches and unknown URLs keep answering 404 instead of 405.
 */
class LegacyRedirectController extends Controller
{
    /**
     * Old standalone pages that duplicate a particulier service, keyed by old slug.
     *
     * @var array<string, string>
     */
    private const array SERVICE_PAGES = [
        'totaal-advies' => 'totaal-advies',
        'basis-advies' => 'basis-advies',
        'afstyling' => 'afstylen',
    ];

    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless($request->isMethod('GET') || $request->isMethod('HEAD'), 404);

        $segments = explode('/', trim($request->path(), '/'));

        $target = match (count($segments)) {
            1 => $this->singleSegmentTarget($segments[0]),
            2 => $this->prefixedTarget($segments[0], $segments[1]),
            default => null,
        };

        abort_if($target === null, 404);

        return redirect()->to($target, 301);
    }

    /**
     * Resolve `/{slug}/`: an old service page or a project.
     */
    private function singleSegmentTarget(string $slug): ?string
    {
        if (array_key_exists($slug, self::SERVICE_PAGES)) {
            $service = Service::query()
                ->where('slug', self::SERVICE_PAGES[$slug])
                ->where('audience', ServiceAudience::Private)
                ->first();

            return $service !== null ? route('services.show', $service) : null;
        }

        $project = Project::query()
            ->published()
            ->where('slug', $slug)
            ->first();

        return $project !== null ? route('portfolio.show', $project) : null;
    }

    /**
     * Resolve `/pakket/{audience}/` and `/category/{slug}/`.
     */
    private function prefixedTarget(string $prefix, string $slug): ?string
    {
        return match ($prefix) {
            'pakket' => ($audience = ServiceAudience::tryFrom($slug)) !== null
                ? route('services.audience', $audience)
                : null,
            'category' => Category::query()
                ->where('slug', $slug)
                ->whereHas('projects', function (Builder $query): void {
                    /** @var Builder<Project> $query */
                    $query->published();
                })
                ->exists()
                ? route('portfolio.index', ['categorie' => $slug])
                : null,
            default => null,
        };
    }
}
