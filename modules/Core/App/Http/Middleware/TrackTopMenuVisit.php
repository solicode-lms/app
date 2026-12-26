<?php

namespace Modules\Core\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Services\TopMenuShortcutService;
use Modules\PkgAutorisation\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enregistre la consultation d'un écran de menu (`GET` HTML `200 OK` hors AJAX/JSON)
 * afin d'alimenter les raccourcis dynamiques de la barre supérieure ActiveUI.
 */
class TrackTopMenuVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$this->shouldTrack($request, $response)) {
            return $response;
        }

        $user = Auth::user();
        $routeName = $request->route()?->getName();

        if (!$user instanceof User || !is_string($routeName) || $routeName === '') {
            return $response;
        }

        try {
            app(TopMenuShortcutService::class)->recordVisit($user, $routeName);
        } catch (\Throwable) {
            // Ne jamais bloquer le rendu d'une page si le suivi ne peut pas être persisté.
        }

        return $response;
    }

    protected function shouldTrack(Request $request, Response $response): bool
    {
        if (!Auth::check()) {
            return false;
        }

        if (!$request->isMethod('GET')) {
            return false;
        }

        if ($request->ajax() || $request->expectsJson()) {
            return false;
        }

        if ($response->getStatusCode() !== Response::HTTP_OK) {
            return false;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));

        return str_contains($contentType, 'text/html');
    }
}
