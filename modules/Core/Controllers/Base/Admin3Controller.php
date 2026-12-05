<?php
// Gapp v3

namespace Modules\Core\Controllers\Base;

use App\Http\Middleware\CheckDynamicPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Contrôleur parent d'administration V3 (authentification, permissions dynamiques
 * et utilitaires communs aux contrôleurs d'administration avec ou sans CRUD).
 *
 * Totalement découplé de `ViewStateService`, `ContextState` et `SessionState`.
 *
 * @gapp-version V3
 */
class Admin3Controller extends AppController
{
    protected $service = null;

    /**
     * Configure les middlewares V3 (authentification + permissions dynamiques).
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(CheckDynamicPermission::class);
    }

    /**
     * Retourne le service métier attaché au contrôleur (si défini).
     */
    protected function getService()
    {
        return $this->service;
    }

    /**
     * Retourne une liste filtrée simple au format JSON (utilitaire générique d'administration).
     */
    public function getData(Request $request)
    {
        abort_if(!$this->service, 404);

        $filter = $request->query('filter');
        $value = $request->query('value');

        if (!$filter || !$value) {
            return response()->json([
                'errors' => 'getData : Les paramètres "filter" et "value" sont requis',
            ], 400);
        }

        $entities = $this->service->getData((string) $filter, $value);

        return response()->json($entities->map(static fn ($entity) => array_merge(
            $entity->toArray(),
            ['toString' => (string) $entity]
        )));
    }

    /**
     * Vérifie la permission dynamique Spatie `<action>-<controller>`.
     */
    protected function authorizeAction(string $action): void
    {
        $controller = $this->getControllerName();
        $permission = "{$action}-{$controller}";

        if (!auth()->user()?->can($permission)) {
            abort(403, "Permission refusée : {$permission}");
        }
    }

    /**
     * Déduit le nom camelCase du contrôleur courant (ex: `ArticleController` -> `article`).
     */
    protected function getControllerName(): string
    {
        $class = class_basename(static::class);
        $controllerName = preg_replace('/Controller$/', '', $class);

        return Str::camel((string) $controllerName);
    }

    /**
     * Déduit le nom StudlyCase du modèle associé au contrôleur.
     */
    protected function getModelName(): string
    {
        return Str::studly($this->getControllerName());
    }
}
