<?php

namespace Modules\PkgGapp\Services;

use Illuminate\Validation\ValidationException;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\YamlRecord;
use Modules\PkgGapp\Services\Base\BaseGappAppliedDirectiveService;
use Modules\PkgGapp\Services\GappStudio\StudioDirectiveOptionsService;
use Modules\PkgGapp\Services\GappStudio\StudioMetadataService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;

/**
 * Service métier GappAppliedDirective — pilote toutes les directives appliquées aux 4 portées
 * (`project`, `entity`, `attribute`, `relation`) avec validation stricte (422) et guide interactif.
 *
 * @gapp-custom-validated: 2026-12-28 | Persistance YAML-First via StudioMetadataService + handler dataCalcul contextuel
 * @gapp-version V3
 */
class GappAppliedDirectiveService extends BaseGappAppliedDirectiveService
{
    protected array $namedHandlers = [
        'resolve_directive_meta' => 'handleResolveDirectiveMeta',
    ];

    protected function repo(): YamlGappRepository
    {
        return app(YamlGappRepository::class);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function loadRawItems(): array
    {
        return $this->repo()->listAllAppliedDirectives();
    }

    /**
     * Applique une directive dans `gapp/project.yaml` ou `gapp/entities/<Pkg>/<Entity>.yaml` via `StudioMetadataService`.
     */
    public function create(array|object $data): YamlRecord
    {
        $payload = is_object($data) ? (array) $data : $data;
        $saved = $this->applyDirectivePayload($payload);

        return $this->find((int) $saved['id']) ?? $this->hydrateRecord([
            'id' => (int) $saved['id'],
            'scope' => (string) $saved['scope'],
            'gapp_entity_id' => $saved['e_model_id'],
            'target_key' => (string) ($payload['target_key'] ?? ''),
            'catalogue_directive_id' => (int) $saved['definition_id'],
            'value' => is_scalar($saved['value']) ? (string) $saved['value'] : json_encode($saved['value']),
            'is_implemented' => (bool) ($saved['is_implemented'] ?? false),
            'reference' => (string) ($saved['definition_reference'] ?? ''),
        ]);
    }

    /**
     * Met à jour une directive appliquée (supprime l'ancienne si cible/directive changée).
     */
    public function update(int|string|object $idOrItem, array $data): YamlRecord
    {
        $id = is_object($idOrItem) && method_exists($idOrItem, 'getKey')
            ? (int) $idOrItem->getKey()
            : (int) $idOrItem;
        $existing = $this->find($id);
        if (!$existing) {
            throw new BlException(__('Directive appliquée introuvable (:id).', ['id' => $id]));
        }

        $merged = array_merge($existing->toArray(), $data);
        $saved = $this->applyDirectivePayload($merged);

        if ((int) $saved['id'] !== $id) {
            try {
                app(StudioMetadataService::class)->deleteMetadata($id);
            } catch (\Throwable) {
                // Déjà absente
            }
        }

        return $this->find((int) $saved['id']) ?? $existing;
    }

    /**
     * Supprime une directive appliquée et enregistre l'annulation dans `StudioPendingChangesService`.
     */
    public function destroy(int|string $id): bool
    {
        $existing = $this->find((int) $id);
        if (!$existing) {
            return false;
        }
        app(StudioMetadataService::class)->deleteMetadata((int) $id);

        return true;
    }

    /**
     * Handler serveur `on_change: server:resolve_directive_meta` appelé par `dataCalcul()`.
     * Retourne le guide, les options contextuelles et les cibles (colonnes/relations) pour l'UI guidée.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function handleResolveDirectiveMeta(array $data): array
    {
        $catalog = $this->repo()->getCatalog();
        $dirId = (int) ($data['catalogue_directive_id'] ?? 0);
        $def = $dirId > 0 ? ($catalog['by_id'][$dirId] ?? null) : null;

        $entityId = !empty($data['gapp_entity_id']) ? (int) $data['gapp_entity_id'] : null;
        $modelEntry = $entityId ? $this->repo()->findModelById($entityId) : null;
        $targetKey = trim((string) ($data['target_key'] ?? ''));

        $scope = $def ? (string) $def['scope'] : $this->repo()->normalizeScope((string) ($data['scope'] ?? 'entity'));

        $targetOptions = [];
        $fieldEntry = null;
        if ($modelEntry) {
            foreach (($modelEntry['fields'] ?? []) as $f) {
                $isRel = !empty($f['is_relation']);
                if ($scope === 'attribute' && !$isRel) {
                    $targetOptions[] = ['value' => (string) $f['key'], 'label' => "{$f['key']} ({$f['data_type']})"];
                    if ((string) $f['key'] === $targetKey) {
                        $fieldEntry = $f;
                    }
                } elseif ($scope === 'relation' && ($isRel || !empty($f['relation']))) {
                    $relKey = (string) ($f['relation'] ?: $f['key']);
                    $targetOptions[] = ['value' => $relKey, 'label' => "{$relKey} ({$f['data_type']})"];
                    if ($relKey === $targetKey || (string) $f['key'] === $targetKey) {
                        $fieldEntry = $f;
                    }
                }
            }
        }

        $valueOptions = [];
        $guide = null;
        if ($def) {
            $optSvc = app(StudioDirectiveOptionsService::class);
            $rawOpts = $optSvc->resolveAllowedValuesForDirective($def, $modelEntry, $fieldEntry);
            $valueOptions = array_map(
                static fn (string $v): array => ['value' => $v, 'label' => $v],
                $rawOpts
            );
            $guide = app(MetadataGuideService::class)->getGuideForDefinition($def);
        }

        return [
            'scope' => $scope,
            '__directive_meta' => [
                'found' => $def !== null,
                'slug' => $def['slug'] ?? '',
                'scope' => $scope,
                'title_fr' => $def['title_fr'] ?? '',
                'type' => $def['type'] ?? 'String',
                'is_implemented' => (bool) ($def['is_implemented'] ?? false),
                'description' => $def['description'] ?? '',
                'default_value' => $def['default_value'] ?? null,
                'example_value' => $def['example_value'] ?? null,
                'value_ui' => $def['value_ui'] ?? null,
                'strict_values' => (bool) ($def['strict_values'] ?? false),
                'value_options' => $valueOptions,
                'target_options' => $targetOptions,
                'guide' => $guide,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function applyDirectivePayload(array $payload): array
    {
        $catalog = $this->repo()->getCatalog();
        $dirId = (int) ($payload['catalogue_directive_id'] ?? 0);
        $def = $catalog['by_id'][$dirId] ?? null;
        if (!$def) {
            throw new BlException(__('Sélectionnez une directive valide du catalogue.'));
        }

        $scope = (string) $def['scope'];
        $slug = (string) $def['slug'];
        $entityId = !empty($payload['gapp_entity_id']) ? (int) $payload['gapp_entity_id'] : null;
        $targetKey = trim((string) ($payload['target_key'] ?? ''));

        $togglePayload = [
            'scope' => $scope,
            'slug' => $slug,
            'e_model_id' => $entityId,
            'value' => $payload['value'] ?? null,
        ];

        if ($scope === 'attribute' || $scope === 'relation') {
            $model = $entityId ? $this->repo()->findModelById($entityId) : null;
            if (!$model) {
                throw new BlException(__('Une entité cible est requise pour la portée :scope.', ['scope' => $scope]));
            }
            if ($targetKey === '') {
                throw new BlException(__('Indiquez le nom de la colonne ou relation cible (target_key).'));
            }

            $matchedFieldId = null;
            foreach (($model['fields'] ?? []) as $f) {
                if ($scope === 'attribute' && empty($f['is_relation']) && (string) $f['key'] === $targetKey) {
                    $matchedFieldId = (int) $f['id'];
                    break;
                }
                if ($scope === 'relation' && ((string) ($f['relation'] ?? '') === $targetKey || (string) $f['key'] === $targetKey)) {
                    $matchedFieldId = (int) $f['id'];
                    $togglePayload['relation_key'] = $targetKey;
                    break;
                }
            }
            if (!$matchedFieldId) {
                throw new BlException(__("Cible « :target » introuvable sur l'entité :entity.", [
                    'target' => $targetKey,
                    'entity' => $model['name'],
                ]));
            }
            $togglePayload['e_data_field_id'] = $matchedFieldId;
        }

        try {
            return app(StudioMetadataService::class)->toggleQuickMetadata($togglePayload);
        } catch (BlException $e) {
            throw ValidationException::withMessages([
                'value' => [$e->getMessage()],
            ]);
        }
    }

    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();

        foreach ($this->fieldsFilterable as &$f) {
            if (($f['field'] ?? '') === 'scope') {
                $f['placeholder'] = __('Toutes les portées');
                $f['options'] = [
                    ['id' => 'project', 'label' => 'Projet (Niveau 0)'],
                    ['id' => 'entity', 'label' => 'Entité (Niveau 1)'],
                    ['id' => 'attribute', 'label' => 'Attribut (Niveau 2)'],
                    ['id' => 'relation', 'label' => 'Relation (Niveau 3)'],
                ];
            }
        }
        unset($f);
    }

    public function getIndexStats(): array
    {
        $all = $this->all();
        return [
            [
                'icon' => 'fas fa-sliders-h',
                'label' => __('Appliquées'),
                'code' => 'total',
                'value' => $all->count(),
                'filterField' => null,
                'filterValue' => null,
            ],
            [
                'icon' => 'fas fa-check-circle',
                'label' => __('Implémentées'),
                'code' => 'implemented',
                'value' => $all->where('is_implemented', true)->count(),
                'filterField' => 'is_implemented',
                'filterValue' => '1',
            ],
            [
                'icon' => 'fas fa-cube',
                'label' => __('Entité'),
                'code' => 'entity',
                'value' => $all->where('scope', 'entity')->count(),
                'filterField' => 'scope',
                'filterValue' => 'entity',
            ],
            [
                'icon' => 'fas fa-columns',
                'label' => __('Attribut'),
                'code' => 'attribute',
                'value' => $all->where('scope', 'attribute')->count(),
                'filterField' => 'scope',
                'filterValue' => 'attribute',
            ],
        ];
    }
}
