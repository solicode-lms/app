<?php

namespace App\View\Components;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;
use Illuminate\View\View;
use Modules\Core\Services\GuideService;
use Modules\PkgAutorisation\Models\User;

/**
 * Bouton contextuel `? Aide` ouvrant la modale globale des guides utilisateurs.
 */
class GuideAideButton extends Component
{
    public ?string $guide;
    public ?string $section;
    public string $label;
    public string $variant;
    /** @var array<string, mixed>|null */
    public ?array $extraContext;
    public ?string $resolvedGuide = null;
    public ?string $resolvedSection = null;
    public ?string $fallbackUrl = null;

    /**
     * @param array<string, mixed>|null $extraContext
     */
    public function __construct(
        ?string $guide = null,
        ?string $section = null,
        string $label = 'Aide',
        string $variant = 'compact',
        ?array $extraContext = null
    ) {
        $this->guide = $guide !== null && trim($guide) !== '' ? trim($guide) : null;
        $this->section = $section !== null && trim($section) !== '' ? ltrim(trim($section), '#') : null;
        $this->label = $label;
        $this->variant = $variant;
        $this->extraContext = $extraContext;

        $this->resolveTarget();
    }

    public function shouldRender(): bool
    {
        return $this->resolvedGuide !== null;
    }

    public function render(): View|string
    {
        if (!$this->shouldRender()) {
            return '';
        }

        return view('components.guide-aide-button');
    }

    protected function resolveTarget(): void
    {
        if (!Auth::check()) {
            return;
        }

        $user = Auth::user();
        if (!$user instanceof User) {
            return;
        }

        /** @var GuideService $guideService */
        $guideService = app(GuideService::class);

        if ($this->guide !== null) {
            if (!$guideService->canAccessGuide($user, $this->guide)) {
                return;
            }

            $this->resolvedGuide = $this->guide;
            $this->resolvedSection = $this->section;
            $this->fallbackUrl = Route::has('core.guides.index')
                ? route('core.guides.index', array_filter([
                    'guide' => $this->resolvedGuide,
                    'anchor' => $this->resolvedSection,
                ]))
                : null;

            return;
        }

        $request = request();
        $routeName = Route::currentRouteName();
        $routeContext = array_merge([
            'viewType' => $request->query('viewType'),
            'apprenant_id' => $request->query('apprenant_id'),
            'path' => $request->path(),
        ], $this->extraContext ?? []);

        $context = $guideService->resolveContextForRoute($user, $routeName, $routeContext);
        if ($context['guide'] === null) {
            return;
        }

        $this->resolvedGuide = $context['guide'];
        $this->resolvedSection = $this->section ?? $context['anchor'];
        $this->fallbackUrl = Route::has('core.guides.index')
            ? route('core.guides.index', array_filter([
                'guide' => $this->resolvedGuide,
                'anchor' => $this->resolvedSection,
                'route' => $routeName,
            ]))
            : null;
    }
}
