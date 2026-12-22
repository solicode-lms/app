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
    public ?string $resolvedGuide = null;
    public ?string $resolvedSection = null;

    public function __construct(
        ?string $guide = null,
        ?string $section = null,
        string $label = 'Aide',
        string $variant = 'compact'
    ) {
        $this->guide = $guide !== null && trim($guide) !== '' ? trim($guide) : null;
        $this->section = $section !== null && trim($section) !== '' ? ltrim(trim($section), '#') : null;
        $this->label = $label;
        $this->variant = $variant;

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

            return;
        }

        $context = $guideService->resolveContextForRoute($user, Route::currentRouteName());
        if ($context['guide'] === null) {
            return;
        }

        $this->resolvedGuide = $context['guide'];
        $this->resolvedSection = $this->section ?? $context['anchor'];
    }
}
