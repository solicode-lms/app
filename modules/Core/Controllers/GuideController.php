<?php

namespace Modules\Core\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Core\Controllers\Base\AppController;
use Modules\Core\Services\GuideService;
use Modules\PkgAutorisation\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class GuideController extends AppController
{
    /**
     * Affiche la page dédiée des guides utilisateurs accessibles à l'utilisateur connecté.
     *
     * @DynamicPermissionIgnore
     */
    public function index(Request $request, GuideService $guideService): View
    {
        abort_unless(Auth::check(), 403);

        /** @var User $user */
        $user = Auth::user();
        $accessibleGuides = $guideService->getAccessibleGuides($user);

        if ($accessibleGuides === []) {
            abort(403, 'Aucun guide utilisateur accessible pour votre rôle.');
        }

        $routeName = is_string($request->query('route')) ? trim((string) $request->query('route')) : null;
        $context = $guideService->resolveContextForRoute($user, $routeName);

        $requestedGuide = $request->query('guide');
        if (is_string($requestedGuide) && trim($requestedGuide) !== '') {
            $selectedSlug = trim($requestedGuide);
            if (!$guideService->hasGuide($selectedSlug)) {
                abort(404, "Guide introuvable : {$selectedSlug}");
            }
            if (!$guideService->canAccessGuide($user, $selectedSlug)) {
                abort(403, "Accès refusé au guide : {$selectedSlug}");
            }
        } else {
            $selectedSlug = $context['guide'] ?? (string) array_key_first($accessibleGuides);
        }

        $requestedAnchor = $request->query('anchor');
        $activeAnchor = is_string($requestedAnchor) && trim($requestedAnchor) !== ''
            ? ltrim(trim($requestedAnchor), '#')
            : ($context['guide'] === $selectedSlug ? $context['anchor'] : null);

        $renderedGuide = null;
        if ($guideService->guideFileExists($selectedSlug)) {
            $renderedGuide = $guideService->renderGuide($user, $selectedSlug);
        }

        return view('Core::guides.index', [
            'accessibleGuides' => array_values($accessibleGuides),
            'selectedSlug' => $selectedSlug,
            'renderedGuide' => $renderedGuide,
            'activeAnchor' => $activeAnchor,
        ]);
    }

    /**
     * Retourne en JSON le contenu HTML et le sommaire d'un guide utilisateur autorisé.
     *
     * @DynamicPermissionIgnore
     */
    public function show(Request $request, GuideService $guideService, ?string $slug = null): JsonResponse
    {
        abort_unless(Auth::check(), 403);

        /** @var User $user */
        $user = Auth::user();
        $routeName = is_string($request->query('route')) ? trim((string) $request->query('route')) : null;
        $requestedAnchor = $request->query('anchor');
        $cleanRequestedAnchor = is_string($requestedAnchor) && trim($requestedAnchor) !== ''
            ? ltrim(trim($requestedAnchor), '#')
            : null;

        $context = $guideService->resolveContextForRoute($user, $routeName);

        if ($slug === null || trim($slug) === '') {
            $targetSlug = $context['guide'];
            if ($targetSlug === null) {
                abort(403, 'Aucun guide utilisateur accessible pour votre rôle.');
            }
            $activeAnchor = $cleanRequestedAnchor ?? $context['anchor'];
        } else {
            $targetSlug = trim($slug);
            if (!$guideService->hasGuide($targetSlug)) {
                abort(404, "Guide introuvable : {$targetSlug}");
            }
            if (!$guideService->canAccessGuide($user, $targetSlug)) {
                abort(403, "Accès refusé au guide : {$targetSlug}");
            }
            $activeAnchor = $cleanRequestedAnchor ?? ($context['guide'] === $targetSlug ? $context['anchor'] : null);
        }

        try {
            $rendered = $guideService->renderGuide($user, $targetSlug);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (NotFoundHttpException $e) {
            abort(404, $e->getMessage());
        }

        $accessibleGuides = array_values(array_map(
            static fn (array $guide): array => [
                'slug' => $guide['slug'],
                'title' => $guide['title'],
            ],
            $guideService->getAccessibleGuides($user)
        ));

        return response()->json([
            'slug' => $rendered['slug'],
            'title' => $rendered['title'],
            'html' => $rendered['html'],
            'toc' => $rendered['toc'],
            'accessibleGuides' => $accessibleGuides,
            'activeAnchor' => $activeAnchor,
        ]);
    }
}
