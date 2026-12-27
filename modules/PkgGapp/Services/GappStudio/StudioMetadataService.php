<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;

/**
 * Persistance directe YAML-First des directives (`gapp/entities/*.yaml` et `gapp/project.yaml`) depuis Gapp Studio.
 */
class StudioMetadataService
{
    public const ALLOWED_GENERATION_MODES = ['business_only', 'full_crud', 'embedded_crud', 'none'];

    private StudioDirectiveOptionsService $directiveOptionsService;
    private StudioPendingChangesService $pendingChangesService;

    public function __construct(
        private readonly YamlGappRepository $yamlRepo,
        ?StudioDirectiveOptionsService $directiveOptionsService = null,
        ?StudioPendingChangesService $pendingChangesService = null,
    ) {
        $this->directiveOptionsService = $directiveOptionsService ?? app(StudioDirectiveOptionsService::class);
        $this->pendingChangesService = $pendingChangesService ?? app(StudioPendingChangesService::class);
    }

    /**
     * Enregistre une directive directement dans `gapp/entities/<Module>/<Entity>.yaml` ou `gapp/project.yaml`.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws BlException
     */
    public function toggleQuickMetadata(array $data): array
    {
        $rawRef = trim((string) ($data['definition_reference'] ?? $data['slug'] ?? ''));
        $requestedScope = trim((string) ($data['scope'] ?? ''));
        $rawValue = $data['value'] ?? null;

        // Compatibilité alias legacy éventuels
        $invertBool = false;
        if (isset(YamlGappRepository::LEGACY_SLUG_ALIASES[$rawRef])) {
            $alias = YamlGappRepository::LEGACY_SLUG_ALIASES[$rawRef];
            $rawRef = $alias['slug'];
            if ($requestedScope === '') {
                $requestedScope = $alias['scope'];
            }
            $invertBool = (bool) ($alias['invert'] ?? false);
        }

        $targetFieldId = !empty($data['e_data_field_id']) ? (int) $data['e_data_field_id'] : null;
        $targetModelId = !empty($data['e_model_id']) ? (int) $data['e_model_id'] : null;
        $relationKey = trim((string) ($data['relation_key'] ?? ''));

        // Déterminer la portée
        $scope = $requestedScope !== ''
            ? $this->yamlRepo->normalizeScope($requestedScope)
            : ($targetFieldId ? 'attribute' : ($targetModelId ? 'entity' : 'project'));

        // Cas spécial toggle rapide "in_form" -> met à jour la directive canonique `hidden_on`
        if ($rawRef === 'in_form') {
            return $this->toggleInFormHelper($targetFieldId, $rawValue);
        }

        // Chercher la définition dans le catalogue YAML
        $def = $this->yamlRepo->findDirectiveDefinition($scope, $rawRef)
            ?? ($scope === 'relation' ? $this->yamlRepo->findDirectiveDefinition('attribute', $rawRef) : null)
            ?? ($scope === 'attribute' ? $this->yamlRepo->findDirectiveDefinition('relation', $rawRef) : null);

        if (!$def) {
            throw new BlException(__("Directive « :ref » introuvable dans gapp/catalogue-directives/ (portée :scope).", [
                'ref' => $rawRef,
                'scope' => $scope,
            ]));
        }

        if ($rawRef === 'generation' && !in_array((string) $rawValue, self::ALLOWED_GENERATION_MODES, true)) {
            throw new BlException(__('Valeur generation invalide (:val).', ['val' => (string) $rawValue]));
        }

        $typedValue = $this->coerceTypedValue($def, $rawValue);
        if ($invertBool && is_bool($typedValue)) {
            $typedValue = !$typedValue;
        }

        // Portée 0 : Projet (`gapp/project.yaml`)
        if ($scope === 'project') {
            $this->validateAgainstDirectiveRules($def, $typedValue, null, null);
            $project = $this->yamlRepo->getProject();
            $project['directives'] = is_array($project['directives'] ?? null) ? $project['directives'] : [];
            $hadOld = array_key_exists($rawRef, $project['directives']);
            $oldVal = $hadOld ? $project['directives'][$rawRef] : null;
            $project['directives'][$rawRef] = $typedValue;
            $this->yamlRepo->writeProject($project);
            $this->pendingChangesService->recordChange([
                'scope' => 'project',
                'slug' => $rawRef,
                'title_fr' => (string) ($def['title_fr'] ?? $rawRef),
                'is_implemented' => (bool) $def['is_implemented'],
                'had_old_value' => $hadOld,
                'old_value' => $oldVal,
                'has_new_value' => true,
                'new_value' => $typedValue,
            ]);

            return [
                'id' => $this->yamlRepo->encodeAppliedId('project', 0, (int) $def['id']),
                'definition_id' => (int) $def['id'],
                'definition_reference' => $rawRef,
                'scope' => 'project',
                'e_model_id' => null,
                'e_data_field_id' => null,
                'value' => $typedValue,
                'is_implemented' => (bool) $def['is_implemented'],
                'saved_to_yaml' => true,
                'pending_export' => false,
                'pending_changes' => $this->pendingChangesService->getPendingSummary(),
            ];
        }

        // Portée 1 : Entité (`gapp/entities/<Module>/<Entity>.yaml -> entity`)
        if ($scope === 'entity') {
            $model = $targetModelId ? $this->yamlRepo->findModelById($targetModelId) : null;
            if (!$model) {
                throw new BlException(__("Une entité valide (e_model_id) est requise pour « :ref ».", ['ref' => $rawRef]));
            }

            $this->validateAgainstDirectiveRules($def, $typedValue, $model, null);

            $doc = $this->yamlRepo->readEntityYaml($model['package_name'], $model['name']);
            $doc['entity'] = is_array($doc['entity'] ?? null) ? $doc['entity'] : [];
            $hadOld = array_key_exists($rawRef, $doc['entity']);
            $oldVal = $hadOld ? $doc['entity'][$rawRef] : null;
            $doc['entity'][$rawRef] = $typedValue;
            $this->yamlRepo->writeEntityYaml($model['package_name'], $model['name'], $doc);
            $this->pendingChangesService->recordChange([
                'scope' => 'entity',
                'package_name' => (string) $model['package_name'],
                'model_name' => (string) $model['name'],
                'slug' => $rawRef,
                'title_fr' => (string) ($def['title_fr'] ?? $rawRef),
                'is_implemented' => (bool) $def['is_implemented'],
                'had_old_value' => $hadOld,
                'old_value' => $oldVal,
                'has_new_value' => true,
                'new_value' => $typedValue,
            ]);

            return [
                'id' => $this->yamlRepo->encodeAppliedId('entity', (int) $model['id'], (int) $def['id']),
                'definition_id' => (int) $def['id'],
                'definition_reference' => $rawRef,
                'scope' => 'entity',
                'e_model_id' => (int) $model['id'],
                'e_data_field_id' => null,
                'value' => $typedValue,
                'is_implemented' => (bool) $def['is_implemented'],
                'saved_to_yaml' => true,
                'pending_export' => false,
                'pending_changes' => $this->pendingChangesService->getPendingSummary(),
            ];
        }

        // Portée 2 ou 3 : Attribut ou Relation (`gapp/entities/<Module>/<Entity>.yaml -> attributes | relations`)
        $field = $targetFieldId ? $this->yamlRepo->findFieldById($targetFieldId) : null;
        if (!$field && $scope === 'relation' && $targetModelId && $relationKey !== '') {
            $model = $this->yamlRepo->findModelById($targetModelId);
            if ($model) {
                foreach ($model['fields'] as $f) {
                    if (($f['relation'] ?? null) === $relationKey || ($f['key'] ?? null) === $relationKey) {
                        $field = $f;
                        break;
                    }
                }
            }
        }

        if (!$field) {
            throw new BlException(__("Un attribut ou une relation valide est requis pour « :ref ».", ['ref' => $rawRef]));
        }

        $ownerModel = $this->yamlRepo->findModelById((int) $field['model_id']);
        $this->validateAgainstDirectiveRules($def, $typedValue, $ownerModel, $field);

        $doc = $this->yamlRepo->readEntityYaml($field['module'], $field['entity']);
        $sectionKey = !empty($field['is_relation']) ? 'relations' : 'attributes';
        $targetKey = (string) $field['key'];
        $doc[$sectionKey] = is_array($doc[$sectionKey] ?? null) ? $doc[$sectionKey] : [];
        $doc[$sectionKey][$targetKey] = is_array($doc[$sectionKey][$targetKey] ?? null) ? $doc[$sectionKey][$targetKey] : [];
        $hadOld = array_key_exists($rawRef, $doc[$sectionKey][$targetKey]);
        $oldVal = $hadOld ? $doc[$sectionKey][$targetKey][$rawRef] : null;
        $doc[$sectionKey][$targetKey][$rawRef] = $typedValue;
        $this->yamlRepo->writeEntityYaml($field['module'], $field['entity'], $doc);

        $effectiveScope = !empty($field['is_relation']) ? 'relation' : 'attribute';
        $this->pendingChangesService->recordChange([
            'scope' => $effectiveScope,
            'package_name' => (string) $field['module'],
            'model_name' => (string) $field['entity'],
            'target_key' => $targetKey,
            'slug' => $rawRef,
            'title_fr' => (string) ($def['title_fr'] ?? $rawRef),
            'is_implemented' => (bool) $def['is_implemented'],
            'had_old_value' => $hadOld,
            'old_value' => $oldVal,
            'has_new_value' => true,
            'new_value' => $typedValue,
        ]);

        return [
            'id' => $this->yamlRepo->encodeAppliedId($effectiveScope, (int) $field['id'], (int) $def['id']),
            'definition_id' => (int) $def['id'],
            'definition_reference' => $rawRef,
            'scope' => $effectiveScope,
            'e_model_id' => (int) $field['model_id'],
            'e_data_field_id' => (int) $field['id'],
            'value' => $typedValue,
            'is_implemented' => (bool) $def['is_implemented'],
            'saved_to_yaml' => true,
            'pending_export' => false,
            'pending_changes' => $this->pendingChangesService->getPendingSummary(),
        ];
    }

    /**
     * Supprime une directive appliquée depuis son identifiant encodé YAML.
     *
     * @return array<string, mixed>
     * @throws BlException
     */
    public function deleteMetadata(int $appliedId): array
    {
        $decoded = $this->yamlRepo->decodeAppliedId($appliedId);
        if (!$decoded) {
            throw new BlException(__('Directive appliquée introuvable (:id).', ['id' => $appliedId]));
        }

        $catalog = $this->yamlRepo->getCatalog();
        $def = $catalog['by_id'][$decoded['definition_id']] ?? null;
        if (!$def) {
            throw new BlException(__('Définition de directive introuvable (:id).', ['id' => $decoded['definition_id']]));
        }

        $slug = (string) $def['slug'];
        $scope = $decoded['scope'];
        $targetId = $decoded['target_id'];

        if ($scope === 'project') {
            $project = $this->yamlRepo->getProject();
            if (is_array($project['directives'] ?? null) && array_key_exists($slug, $project['directives'])) {
                $oldVal = $project['directives'][$slug];
                unset($project['directives'][$slug]);
                $this->yamlRepo->writeProject($project);
                $this->pendingChangesService->recordChange([
                    'scope' => 'project',
                    'slug' => $slug,
                    'title_fr' => (string) ($def['title_fr'] ?? $slug),
                    'is_implemented' => (bool) ($def['is_implemented'] ?? false),
                    'had_old_value' => true,
                    'old_value' => $oldVal,
                    'has_new_value' => false,
                    'new_value' => null,
                ]);
            }
            return [
                'id' => $appliedId,
                'definition_reference' => $slug,
                'e_model_id' => null,
                'e_data_field_id' => null,
                'saved_to_yaml' => true,
                'pending_export' => false,
                'pending_changes' => $this->pendingChangesService->getPendingSummary(),
            ];
        }

        if ($scope === 'entity') {
            $model = $this->yamlRepo->findModelById($targetId);
            if (!$model) {
                throw new BlException(__('Entité introuvable (:id).', ['id' => $targetId]));
            }
            $doc = $this->yamlRepo->readEntityYaml($model['package_name'], $model['name']);
            if (is_array($doc['entity'] ?? null) && array_key_exists($slug, $doc['entity'])) {
                $oldVal = $doc['entity'][$slug];
                unset($doc['entity'][$slug]);
                $this->yamlRepo->writeEntityYaml($model['package_name'], $model['name'], $doc);
                $this->pendingChangesService->recordChange([
                    'scope' => 'entity',
                    'package_name' => (string) $model['package_name'],
                    'model_name' => (string) $model['name'],
                    'slug' => $slug,
                    'title_fr' => (string) ($def['title_fr'] ?? $slug),
                    'is_implemented' => (bool) ($def['is_implemented'] ?? false),
                    'had_old_value' => true,
                    'old_value' => $oldVal,
                    'has_new_value' => false,
                    'new_value' => null,
                ]);
            }

            return [
                'id' => $appliedId,
                'definition_reference' => $slug,
                'e_model_id' => (int) $model['id'],
                'e_data_field_id' => null,
                'saved_to_yaml' => true,
                'pending_export' => false,
                'pending_changes' => $this->pendingChangesService->getPendingSummary(),
            ];
        }

        $field = $this->yamlRepo->findFieldById($targetId);
        if (!$field) {
            throw new BlException(__('Attribut ou relation introuvable (:id).', ['id' => $targetId]));
        }

        $doc = $this->yamlRepo->readEntityYaml($field['module'], $field['entity']);
        $sectionKey = !empty($field['is_relation']) ? 'relations' : 'attributes';
        $targetKey = (string) $field['key'];
        if (isset($doc[$sectionKey][$targetKey]) && array_key_exists($slug, $doc[$sectionKey][$targetKey])) {
            $oldVal = $doc[$sectionKey][$targetKey][$slug];
            unset($doc[$sectionKey][$targetKey][$slug]);
            $this->yamlRepo->writeEntityYaml($field['module'], $field['entity'], $doc);
            $this->pendingChangesService->recordChange([
                'scope' => !empty($field['is_relation']) ? 'relation' : 'attribute',
                'package_name' => (string) $field['module'],
                'model_name' => (string) $field['entity'],
                'target_key' => $targetKey,
                'slug' => $slug,
                'title_fr' => (string) ($def['title_fr'] ?? $slug),
                'is_implemented' => (bool) ($def['is_implemented'] ?? false),
                'had_old_value' => true,
                'old_value' => $oldVal,
                'has_new_value' => false,
                'new_value' => null,
            ]);
        }

        return [
            'id' => $appliedId,
            'definition_reference' => $slug,
            'e_model_id' => (int) $field['model_id'],
            'e_data_field_id' => (int) $field['id'],
            'saved_to_yaml' => true,
            'pending_export' => false,
            'pending_changes' => $this->pendingChangesService->getPendingSummary(),
        ];
    }

    /**
     * @return array<string, mixed>
     * @throws BlException
     */
    protected function toggleInFormHelper(?int $fieldId, mixed $rawValue): array
    {
        $field = $fieldId ? $this->yamlRepo->findFieldById($fieldId) : null;
        if (!$field) {
            throw new BlException(__('Attribut cible introuvable pour la visibilité formulaire.'));
        }

        $visible = filter_var($rawValue, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($visible === null) {
            throw new BlException(__('Valeur booléenne attendue pour in_form.'));
        }

        $doc = $this->yamlRepo->readEntityYaml($field['module'], $field['entity']);
        $sectionKey = !empty($field['is_relation']) ? 'relations' : 'attributes';
        $targetKey = (string) $field['key'];
        $doc[$sectionKey][$targetKey] = is_array($doc[$sectionKey][$targetKey] ?? null) ? $doc[$sectionKey][$targetKey] : [];

        $hiddenOn = is_array($doc[$sectionKey][$targetKey]['hidden_on'] ?? null)
            ? $doc[$sectionKey][$targetKey]['hidden_on']
            : [];

        if ($visible) {
            $hiddenOn = array_values(array_diff($hiddenOn, ['create', 'edit']));
        } else {
            $hiddenOn = array_values(array_unique(array_merge($hiddenOn, ['create', 'edit'])));
        }

        $hadOld = array_key_exists('hidden_on', $doc[$sectionKey][$targetKey]);
        $oldVal = $hadOld ? $doc[$sectionKey][$targetKey]['hidden_on'] : null;

        if ($hiddenOn === []) {
            unset($doc[$sectionKey][$targetKey]['hidden_on']);
        } else {
            $doc[$sectionKey][$targetKey]['hidden_on'] = $hiddenOn;
        }

        $this->yamlRepo->writeEntityYaml($field['module'], $field['entity'], $doc);

        $def = $this->yamlRepo->findDirectiveDefinition('attribute', 'hidden_on');
        $effectiveScope = !empty($field['is_relation']) ? 'relation' : 'attribute';
        $this->pendingChangesService->recordChange([
            'scope' => $effectiveScope,
            'package_name' => (string) $field['module'],
            'model_name' => (string) $field['entity'],
            'target_key' => $targetKey,
            'slug' => 'hidden_on',
            'title_fr' => (string) ($def['title_fr'] ?? 'hidden_on'),
            'is_implemented' => (bool) ($def['is_implemented'] ?? true),
            'had_old_value' => $hadOld,
            'old_value' => $oldVal,
            'has_new_value' => $hiddenOn !== [],
            'new_value' => $hiddenOn !== [] ? $hiddenOn : null,
        ]);

        return [
            'id' => $this->yamlRepo->encodeAppliedId($effectiveScope, (int) $field['id'], (int) ($def['id'] ?? 1)),
            'definition_id' => (int) ($def['id'] ?? 1),
            'definition_reference' => 'hidden_on',
            'scope' => $effectiveScope,
            'e_model_id' => (int) $field['model_id'],
            'e_data_field_id' => (int) $field['id'],
            'value' => $visible,
            'saved_to_yaml' => true,
            'pending_export' => false,
            'pending_changes' => $this->pendingChangesService->getPendingSummary(),
        ];
    }

    /**
     * @param array<string, mixed> $def
     * @throws BlException
     */
    public function coerceTypedValue(array $def, mixed $raw): mixed
    {
        $type = ucfirst(strtolower((string) ($def['type'] ?? 'String')));
        $slug = (string) ($def['slug'] ?? '');

        if ($type === FieldTypeEnum::BOOLEAN->value) {
            $bool = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($bool === null) {
                throw new BlException(__('Valeur booléenne attendue pour :ref.', ['ref' => $slug]));
            }
            return $bool;
        }

        if ($type === FieldTypeEnum::INTEGER->value) {
            if ($raw === null || $raw === '' || !is_numeric($raw)) {
                throw new BlException(__('Valeur entière attendue pour :ref.', ['ref' => $slug]));
            }
            return (int) $raw;
        }

        if ($type === FieldTypeEnum::FLOAT->value) {
            if ($raw === null || $raw === '' || !is_numeric($raw)) {
                throw new BlException(__('Valeur décimale attendue pour :ref.', ['ref' => $slug]));
            }
            return (float) $raw;
        }

        if ($type === FieldTypeEnum::JSON->value) {
            if (is_array($raw)) {
                return $raw;
            }
            $jsonStr = trim((string) $raw);
            if ($jsonStr === '') {
                throw new BlException(__('JSON invalide pour :ref.', ['ref' => $slug]));
            }
            $decoded = json_decode($jsonStr, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                // Directives hybrides tolérant une valeur texte simple (ex. badge_colors: "info")
                if ($slug === 'badge_colors') {
                    return $jsonStr;
                }
                throw new BlException(__('JSON invalide pour :ref.', ['ref' => $slug]));
            }
            return $decoded;
        }

        return (string) ($raw ?? '');
    }

    /**
     * Valide strictement la valeur typée contre les options autorisées, sources dynamiques et patterns du catalogue.
     *
     * @param array<string, mixed>      $def
     * @param array<string, mixed>|null $modelEntry
     * @param array<string, mixed>|null $fieldEntry
     * @throws BlException
     */
    public function validateAgainstDirectiveRules(
        array $def,
        mixed $typedValue,
        ?array $modelEntry,
        ?array $fieldEntry
    ): void {
        $slug = (string) ($def['slug'] ?? '');
        $strict = (bool) ($def['strict_values'] ?? false);
        $pattern = (string) ($def['value_pattern'] ?? '');
        $valueUi = (string) ($def['value_ui'] ?? '');

        // 1. Bornes grille ActiveUI (1..12)
        if ($slug === 'col_span' || $slug === 'grid_columns') {
            $intVal = (int) $typedValue;
            if ($intVal < 1 || $intVal > 12) {
                throw new BlException(__('Valeur invalide (:val) pour :ref : un entier entre 1 et 12 est requis.', [
                    'val' => (string) $typedValue,
                    'ref' => $slug,
                ]));
            }
            return;
        }

        // 2. Clés strictes de slots (`entity.slots`)
        if ($slug === 'slots') {
            if (!is_array($typedValue) || array_is_list($typedValue)) {
                throw new BlException(__('La directive slots doit être un objet JSON associant un emplacement officiel à une vue Blade.'));
            }
            foreach ($typedValue as $slotKey => $viewName) {
                if (!in_array((string) $slotKey, StudioDirectiveOptionsService::OFFICIAL_SLOTS, true)) {
                    throw new BlException(__('Emplacement slot invalide « :slot ». Valeurs autorisées : :allowed.', [
                        'slot' => (string) $slotKey,
                        'allowed' => implode(', ', StudioDirectiveOptionsService::OFFICIAL_SLOTS),
                    ]));
                }
                if (!is_string($viewName) || !preg_match('/^[A-Za-z0-9_.:-]+$/', trim($viewName))) {
                    throw new BlException(__('Chemin de vue Blade invalide pour le slot « :slot ».', ['slot' => (string) $slotKey]));
                }
            }
            return;
        }

        // 3. Couleurs strictes de badges (`attribute.badge_colors`)
        if ($slug === 'badge_colors') {
            $colors = StudioDirectiveOptionsService::BADGE_COLORS;
            if (is_string($typedValue)) {
                if (!in_array($typedValue, $colors, true)) {
                    throw new BlException(__('Couleur de badge invalide « :val ». Couleurs autorisées : :allowed.', [
                        'val' => $typedValue,
                        'allowed' => implode(', ', $colors),
                    ]));
                }
                return;
            }
            if (is_array($typedValue)) {
                foreach ($typedValue as $k => $color) {
                    if (!is_string($color) || !in_array($color, $colors, true)) {
                        throw new BlException(__('Couleur de badge invalide pour « :key ». Couleurs autorisées : :allowed.', [
                            'key' => (string) $k,
                            'allowed' => implode(', ', $colors),
                        ]));
                    }
                }
            }
            return;
        }

        // 4. Traitement nommé (`attribute.on_change`) : vérifier format et existence réelle si `server:<nom>`
        if ($slug === 'on_change') {
            $str = trim((string) $typedValue);
            if ($str === '' || ($pattern !== '' && !preg_match("/{$pattern}/", $str))) {
                throw new BlException(__('Identifiant de traitement invalide « :val » pour on_change.', ['val' => $str]));
            }
            if (str_starts_with($str, 'server:')) {
                $allowedHandlers = $this->directiveOptionsService->resolveAllowedValuesForDirective($def, $modelEntry, $fieldEntry);
                if (!in_array($str, $allowedHandlers, true)) {
                    $list = $allowedHandlers !== [] ? implode(', ', $allowedHandlers) : __('aucun $namedHandlers déclaré sur ce Service');
                    throw new BlException(__('Handler serveur introuvable « :val » pour on_change (disponibles : :list).', [
                        'val' => $str,
                        'list' => $list,
                    ]));
                }
            }
            return;
        }

        // 5. Directives strictes (`strict_values: true`) — domaine fermé statique ou dynamique
        if ($strict) {
            $allowed = $this->directiveOptionsService->resolveAllowedValuesForDirective($def, $modelEntry, $fieldEntry);
            if ($allowed === []) {
                $source = (string) ($def['value_source'] ?? '');
                throw new BlException(__('Aucune option disponible pour « :ref » (source : :source). Déclarez d\'abord la configuration parente.', [
                    'ref' => $slug,
                    'source' => $source !== '' ? $source : 'catalogue',
                ]));
            }

            if ($valueUi === 'chips_multi' || is_array($typedValue)) {
                if (!is_array($typedValue)) {
                    throw new BlException(__('Un tableau de valeurs valides est attendu pour :ref.', ['ref' => $slug]));
                }
                foreach ($typedValue as $item) {
                    if (!is_scalar($item) || !in_array((string) $item, $allowed, true)) {
                        throw new BlException(__('Valeur invalide « :val » pour :ref. Valeurs autorisées : :allowed.', [
                            'val' => is_scalar($item) ? (string) $item : json_encode($item),
                            'ref' => $slug,
                            'allowed' => implode(', ', $allowed),
                        ]));
                    }
                }
                return;
            }

            if (!is_scalar($typedValue) || !in_array((string) $typedValue, $allowed, true)) {
                throw new BlException(__('Valeur invalide « :val » pour :ref. Valeurs autorisées : :allowed.', [
                    'val' => is_scalar($typedValue) ? (string) $typedValue : json_encode($typedValue),
                    'ref' => $slug,
                    'allowed' => implode(', ', $allowed),
                ]));
            }
            return;
        }

        // 6. Validation par pattern regex (`icon`, `override_view`, `storage_file`, ...)
        if ($pattern !== '' && is_string($typedValue)) {
            $str = trim($typedValue);
            if ($str === '' || !preg_match("/{$pattern}/", $str)) {
                throw new BlException(__('Format invalide « :val » pour la directive :ref.', [
                    'val' => $str,
                    'ref' => $slug,
                ]));
            }
        }
    }
}
