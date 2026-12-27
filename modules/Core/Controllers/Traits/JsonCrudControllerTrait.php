<?php

namespace Modules\Core\Controllers\Traits;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Modules\Core\App\Jobs\BulkEditJob;
use Modules\Core\App\Manager\JobManager;

/**
 * Trait réutilisable pour factoriser la logique HTTP JSON des contrôleurs CRUD stateless
 * (pagination meta, permissions Spatie/Gate, bulk update synchrone et bulk delete).
 */
trait JsonCrudControllerTrait
{
    /**
     * Extrait et borne le nombre d'éléments par page demandé par le client.
     */
    protected function extractPerPage(Request $request, int $default = 25): int
    {
        $perPage = (int) $request->query('per_page', $default);

        return max(5, min(100, $perPage > 0 ? $perPage : $default));
    }

    /**
     * Formate les métadonnées de pagination attendues par le composant Alpine `dataGrid`.
     *
     * @return array<string, int>
     */
    protected function buildPaginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem() ?? 0,
            'to' => $paginator->lastItem() ?? 0,
        ];
    }

    /**
     * Construit la matrice globale de permissions Spatie pour une entité.
     *
     * @return array<string, bool>
     */
    protected function buildEntityPermissions(string $entitySlug): array
    {
        $user = Auth::user();
        if (!$user) {
            return [
                'index' => false,
                'create' => false,
                'edit' => false,
                'destroy' => false,
                'show' => false,
                'import' => false,
                'export' => false,
            ];
        }

        return [
            'index' => $user->can("index-{$entitySlug}"),
            'create' => $user->can("create-{$entitySlug}"),
            'edit' => $user->can("edit-{$entitySlug}"),
            'destroy' => $user->can("destroy-{$entitySlug}"),
            'show' => $user->can("show-{$entitySlug}"),
            'import' => $user->can("import-{$entitySlug}"),
            'export' => $user->can("export-{$entitySlug}"),
        ];
    }

    /**
     * Calcule la matrice de permissions par ligne (`update`, `delete`, `view`) via Laravel Gate.
     *
     * @return array{update: array<int|string, bool>, delete: array<int|string, bool>, view: array<int|string, bool>}
     */
    protected function buildPermissionsByItem(iterable $items): array
    {
        $matrix = [
            'update' => [],
            'delete' => [],
            'view' => [],
        ];

        foreach ($items as $item) {
            foreach (['update', 'delete', 'view'] as $ability) {
                $matrix[$ability][$item->id] = Gate::check($ability, $item);
            }
        }

        return $matrix;
    }

    /**
     * Convertit les chaînes vides en `null` sur les champs explicitement nullables.
     *
     * @param array<string, mixed> $data
     * @param array<int, string>   $nullableFields
     * @return array<string, mixed>
     */
    protected function normalizeNullableFields(array $data, array $nullableFields): array
    {
        foreach ($nullableFields as $field) {
            if (array_key_exists($field, $data) && $data[$field] === '') {
                $data[$field] = null;
            }
        }

        return $data;
    }

    /**
     * Exécute une mise à jour groupée synchrone avec contrôle de permissions par rôle
     * et validation des champs cochés sans passer par BulkEditJob asynchrone.
     *
     * @param array<int, string> $nullableFields
     */
    protected function executeBulkUpdate(
        Request $request,
        object $service,
        string $idsInputKey,
        string $formRequestClass,
        array $nullableFields = []
    ): JsonResponse {
        $this->authorizeAction('update');

        $ids = $request->input($idsInputKey, $request->input('ids', []));
        $request->merge(['_bulk_ids' => $ids]);

        $request->validate([
            '_bulk_ids' => ['required', 'array', 'min:1'],
            'fields_modifiables' => ['required', 'array', 'min:1'],
        ]);

        $champsCoches = $request->input('fields_modifiables', []);
        $updatableFields = $service->getFieldsEditable();
        $requestedFields = array_values(array_intersect($champsCoches, $updatableFields));

        if (empty($requestedFields)) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun champ sélectionné valide.',
            ], 422);
        }

        $valeursChamps = [];
        foreach ($requestedFields as $field) {
            $valeursChamps[$field] = $request->input($field);
        }

        $form = new $formRequestClass();
        $fullRules = $form->rules();
        $fullMessages = method_exists($form, 'messages') ? $form->messages() : [];

        $allowedAcrossAll = $requestedFields;
        foreach ($ids as $id) {
            $model = $service->find($id);
            $this->authorize('update', $model);

            [, $kept] = $service->sanitizePayloadByRoles(
                $valeursChamps,
                $model,
                $request->user()
            );

            $allowedAcrossAll = array_values(array_intersect($allowedAcrossAll, $kept));
            if (empty($allowedAcrossAll)) {
                break;
            }
        }

        if (empty($allowedAcrossAll)) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun des champs sélectionnés n’est autorisé à être modifié pour les éléments choisis.',
            ], 403);
        }

        $finalPayload = [];
        foreach ($allowedAcrossAll as $field) {
            $value = $valeursChamps[$field] ?? null;
            $rule = $fullRules[$field] ?? null;
            $isRuleNullable = is_string($rule) ? str_contains($rule, 'nullable') : (is_array($rule) && in_array('nullable', $rule, true));

            if (($isRuleNullable || in_array($field, $nullableFields, true)) && $value === '') {
                $value = null;
            }
            $finalPayload[$field] = $value;
        }

        $finalRules = array_intersect_key($fullRules, array_flip($allowedAcrossAll));
        Validator::make($finalPayload, $finalRules, $fullMessages)->validate();

        $ignored = array_values(array_diff($requestedFields, $allowedAcrossAll));
        $message = 'Mise à jour en masse effectuée avec succès.';
        if (!empty($ignored)) {
            $message .= ' Champs ignorés (non autorisés) : ' . implode(', ', $ignored) . '.';
        }

        $moduleName = ucfirst((string) ($service->moduleName ?? ''));
        $modelName = ucfirst((string) ($service->modelName ?? ''));
        $userId = (int) ($request->user()?->getAuthIdentifier() ?? Auth::id() ?? 0);

        if (
            $userId > 0
            && $moduleName !== ''
            && $modelName !== ''
            && method_exists($service, 'bulkUpdateJob')
            && class_exists("Modules\\{$moduleName}\\Services\\{$modelName}Service")
        ) {
            $jobManager = new JobManager();
            $jobManager->init('bulkUpdateJob', $service->modelName, $service->moduleName);

            dispatch(new BulkEditJob(
                $userId,
                $moduleName,
                $modelName,
                'bulkUpdateJob',
                $jobManager->getToken(),
                array_values($ids),
                $allowedAcrossAll,
                $finalPayload
            ));

            return response()->json([
                'success' => true,
                'message' => $message,
                'updated_ids' => array_values($ids),
                'traitement_token' => $jobManager->getToken(),
            ]);
        }

        foreach ($ids as $id) {
            $service->updateOnlyExistanteAttribute($id, $finalPayload);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'updated_ids' => array_values($ids),
        ]);
    }

    /**
     * Exécute une suppression groupée en vérifiant l'autorisation `delete` sur chaque entité.
     */
    protected function executeBulkDelete(
        Request $request,
        object $service,
        string $altIdsKey,
        string $pluralTranslationKey
    ): JsonResponse {
        $this->authorizeAction('destroy');

        $ids = $request->input('ids', $request->input($altIdsKey, []));
        if (!is_array($ids) || count($ids) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun élément sélectionné.',
            ], 422);
        }

        foreach ($ids as $id) {
            $entity = $service->find($id);
            $this->authorize('delete', $entity);
            $service->destroy($id);
        }

        return response()->json([
            'success' => true,
            'message' => __('Core::msg.deleteSuccess', [
                'entityToString' => count($ids) . ' éléments',
                'modelName' => __($pluralTranslationKey),
            ]),
            'deleted_ids' => array_values($ids),
        ]);
    }
}
