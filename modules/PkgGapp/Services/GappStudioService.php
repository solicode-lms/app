<?php

namespace Modules\PkgGapp\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Process;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Models\EPackage;

/**
 * Orchestrateur métier de Gapp Studio (explorateur Package -> Modèle, toggles différés et CLI local sécurisé).
 */
class GappStudioService
{
    public const QUICK_FIELD_BOOLEANS = ['displayInTable', 'displayInForm', 'sortable', 'filterable'];
    public const ALLOWED_GENERATION_MODES = ['business_only', 'full_crud', 'embedded_crud', 'none'];
    public const ALLOWED_CLI_ACTIONS = ['meta:status', 'meta:export', 'make:crud'];

    public function canAccessStudio(User $user): bool
    {
        return $user->hasAnyRole(['root', Role::GAPP_ROLE, Role::ADMIN_ROLE]);
    }

    public function canExecuteCli(User $user): bool
    {
        return $user->hasAnyRole(['root', Role::GAPP_ROLE]);
    }

    /**
     * Retourne l'arborescence EPackage -> EModel enrichie des indicateurs d'audit et generationMode.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCatalogTree(): array
    {
        $analyzer = app(CrudCustomizationAnalyzerService::class);
        $packages = EPackage::query()
            ->with(['eModels' => static fn ($q) => $q->orderBy('name'), 'eModels.eMetadata.eMetadataDefinition'])
            ->orderBy('name')
            ->get();

        return $packages->map(function (EPackage $pkg) use ($analyzer): array {
            $pkgStats = $analyzer->inspectPackage($pkg);
            $models = $pkg->eModels->map(function (EModel $model) use ($analyzer): array {
                $audit = $analyzer->inspectModel($model);
                return [
                    'id' => (int) $model->id,
                    'name' => (string) $model->name,
                    'table_name' => (string) $model->table_name,
                    'reference' => (string) $model->reference,
                    'icone' => (string) ($model->icone ?: $model->getIcone()),
                    'gapp_mode' => $audit['gapp_mode'],
                    'gapp_version' => $audit['gapp_version'],
                    'generation_mode' => $this->resolveGenerationMode($model),
                    'affichage_custom' => (bool) $audit['affichage_custom'],
                    'traitement_custom' => (bool) $audit['traitement_custom'],
                    'unlocked_count' => count($audit['unlocked_base_files'] ?? []),
                ];
            })->values()->all();

            return array_merge([
                'id' => (int) $pkg->id,
                'name' => (string) $pkg->name,
                'reference' => (string) $pkg->reference,
                'models' => $models,
            ], $pkgStats);
        })->values()->all();
    }

    /**
     * Retourne la fiche de travail consolidée d'un EModel (champs, métadonnées, relations, audit).
     *
     * @return array<string, mixed>
     * @throws BlException
     */
    public function getModelWorkspace(int $eModelId): array
    {
        $model = EModel::query()
            ->with([
                'ePackage',
                'eDataFields.eMetadata.eMetadataDefinition',
                'eDataFields.eRelationship',
                'eMetadata.eMetadataDefinition',
                'sourceERelationships.targetEModel',
                'targetERelationships.sourceEModel',
            ])
            ->find($eModelId);

        if (!$model) {
            throw new BlException(__('Modèle EModel introuvable (:id).', ['id' => $eModelId]));
        }

        $analyzer = app(CrudCustomizationAnalyzerService::class);
        $guideService = app(MetadataGuideService::class);
        $fieldService = app(EDataFieldService::class);
        $audit = $analyzer->inspectModel($model);

        $fields = $model->eDataFields
            ->sortBy(static fn (EDataField $f) => [(int) ($f->displayOrder ?? $f->getOrder() ?? 9999), (int) $f->id])
            ->values()
            ->map(function (EDataField $field) use ($fieldService, $analyzer): array {
                $serialized = $fieldService->serializeItem($field);
                $toggles = [];
                foreach (self::QUICK_FIELD_BOOLEANS as $key) {
                    $toggles[$key] = $this->resolveFieldBooleanMetadata($field, $key);
                }

                $fieldMeta = $field->eMetadata->map(static fn (EMetadatum $m): array => [
                    'id' => (int) $m->id,
                    'definition_id' => (int) $m->e_metadata_definition_id,
                    'definition_reference' => (string) ($m->eMetadataDefinition?->reference ?? ''),
                    'value' => $m->getValue(),
                ])->values()->all();

                return [
                    'id' => (int) $field->id,
                    'reference' => (string) $field->reference,
                    'name' => (string) $field->name,
                    'translated_label' => (string) ($serialized['translated_label'] ?? $field->name),
                    'data_type' => (string) $field->data_type,
                    'display_order' => $serialized['displayOrder'],
                    'calculable' => (bool) $field->calculable,
                    'custom_ui' => $analyzer->inspectFieldCustomization($field),
                    'toggles' => $toggles,
                    'metadata' => $fieldMeta,
                ];
            })->all();

        $modelMetadata = $model->eMetadata->map(static function (EMetadatum $m) use ($guideService): array {
            $def = $m->eMetadataDefinition;
            $guide = $def ? $guideService->getGuideForDefinition($def) : null;
            return [
                'id' => (int) $m->id,
                'definition_id' => (int) $m->e_metadata_definition_id,
                'definition_reference' => (string) ($def?->reference ?? ''),
                'type' => (string) ($def?->type ?? ''),
                'groupe' => (string) ($def?->groupe ?? ''),
                'value' => $m->getValue(),
                'value_raw' => $m->value_json ?? $m->value_text ?? $m->value_string ?? $m->value_enum ?? $m->value_integer ?? $m->value_boolean,
                'supported_v3' => (bool) ($guide['supported_v3'] ?? false),
            ];
        })->values()->all();

        $relationships = collect()
            ->merge($model->sourceERelationships->map(fn ($r) => [
                'id' => (int) $r->id,
                'name' => (string) $r->name,
                'type' => (string) $r->type,
                'direction' => 'sortante',
                'related_model' => (string) ($r->targetEModel?->name ?? '—'),
                'edit_has_many' => $this->hasEditHasManyOnModel($model, (string) $r->name),
            ]))
            ->merge($model->targetERelationships->map(fn ($r) => [
                'id' => (int) $r->id,
                'name' => (string) $r->name,
                'type' => (string) $r->type,
                'direction' => 'entrante',
                'related_model' => (string) ($r->sourceEModel?->name ?? '—'),
                'edit_has_many' => false,
            ]))
            ->values()->all();

        return [
            'model' => [
                'id' => (int) $model->id,
                'name' => (string) $model->name,
                'table_name' => (string) $model->table_name,
                'reference' => (string) $model->reference,
                'icone' => (string) ($model->icone ?: $model->getIcone()),
                'is_pivot_table' => (bool) $model->is_pivot_table,
                'package_id' => (int) $model->e_package_id,
                'package_name' => (string) ($model->ePackage?->name ?? ''),
                'generation_mode' => $this->resolveGenerationMode($model),
            ],
            'fields' => $fields,
            'model_metadata' => $modelMetadata,
            'relationships' => $relationships,
            'audit' => $audit,
        ];
    }

    /**
     * Crée ou met à jour une EMetadatum en mode différé (sans exécuter make:crud à chaque clic).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws BlException
     */
    public function toggleQuickMetadata(array $data): array
    {
        $defRef = (string) ($data['definition_reference'] ?? '');
        $definition = EMetadataDefinition::query()->where('reference', $defRef)->first();
        if (!$definition) {
            throw new BlException(__("Définition de métadonnée « :ref » introuvable.", ['ref' => $defRef]));
        }

        $scope = strtolower((string) $definition->scope);
        $targetFieldId = !empty($data['e_data_field_id']) ? (int) $data['e_data_field_id'] : null;
        $targetModelId = !empty($data['e_model_id']) ? (int) $data['e_model_id'] : null;

        if ($scope === 'field' && !$targetFieldId) {
            throw new BlException(__("Un champ (e_data_field_id) est requis pour « :ref ».", ['ref' => $defRef]));
        }
        if ($scope === 'model' && !$targetModelId) {
            throw new BlException(__("Un modèle (e_model_id) est requis pour « :ref ».", ['ref' => $defRef]));
        }

        $rawValue = $data['value'] ?? null;
        if ($defRef === 'generationMode' && !in_array((string) $rawValue, self::ALLOWED_GENERATION_MODES, true)) {
            throw new BlException(__('Valeur generationMode invalide (:val).', ['val' => (string) $rawValue]));
        }

        $columnPayload = $this->buildTypedValuePayload($definition, $rawValue);
        $match = [
            'e_metadata_definition_id' => $definition->id,
            'e_model_id' => $scope === 'model' ? $targetModelId : null,
            'e_data_field_id' => $scope === 'field' ? $targetFieldId : null,
        ];

        $metadatum = EMetadatumService::withoutGappCommands(function () use ($match, $columnPayload) {
            $service = app(EMetadatumService::class);
            $existing = EMetadatum::query()->where($match)->first();
            return $existing
                ? $service->update($existing->id, $columnPayload)
                : $service->create(array_merge($match, $columnPayload));
        });

        return [
            'id' => (int) $metadatum->id,
            'definition_reference' => $defRef,
            'value' => $metadatum->refresh()->getValue(),
            'pending_export' => true,
        ];
    }

    /**
     * Exécute une commande CLI Gapp blanche uniquement en environnement local ou testing.
     *
     * @return array<string, mixed>
     * @throws AuthorizationException|BlException
     */
    public function executeCliAction(string $action, ?int $eModelId, User $user): array
    {
        if (!$this->canExecuteCli($user)) {
            throw new AuthorizationException(__("Seuls les rôles root et gapp peuvent exécuter des commandes Gapp."));
        }
        if (!app()->environment(['local', 'testing'])) {
            throw new AuthorizationException(__("L'exécution de commandes Gapp est strictement réservée aux environnements locaux."));
        }
        if (!in_array($action, self::ALLOWED_CLI_ACTIONS, true)) {
            throw new BlException(__('Commande Gapp non autorisée : :cmd', ['cmd' => $action]));
        }

        $model = null;
        if ($action === 'make:crud') {
            $model = $eModelId ? EModel::query()->find($eModelId) : null;
            if (!$model || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', (string) $model->name)) {
                throw new BlException(__("Modèle cible invalide pour make:crud."));
            }
        }

        $args = match ($action) {
            'meta:status' => ['meta:status', '.'],
            'meta:export' => ['meta:export', '.'],
            'make:crud' => ['make:crud', (string) $model->name, '.'],
        };

        if (app()->runningUnitTests()) {
            return [
                'success' => true,
                'simulated' => true,
                'exit_code' => 0,
                'command' => 'gapp ' . implode(' ', $args),
                'output' => '[TEST] Simulation ' . implode(' ', $args),
                'error_output' => '',
                'audit' => $model ? app(CrudCustomizationAnalyzerService::class)->inspectModel($model) : null,
            ];
        }

        $gappBin = env('GAPP_PATH', 'gapp.cmd');
        $result = Process::path(base_path())->timeout(180)->run(array_merge([$gappBin], $args));

        return [
            'success' => $result->successful(),
            'simulated' => false,
            'exit_code' => (int) ($result->exitCode() ?? 1),
            'command' => 'gapp ' . implode(' ', $args),
            'output' => trim($result->output()),
            'error_output' => trim($result->errorOutput()),
            'audit' => $model ? app(CrudCustomizationAnalyzerService::class)->inspectModel($model) : null,
        ];
    }

    protected function resolveGenerationMode(EModel $model): string
    {
        $meta = $model->eMetadata->first(
            static fn (EMetadatum $m): bool => $m->eMetadataDefinition?->reference === 'generationMode'
        );
        $val = (string) ($meta?->value_string ?? '');

        return in_array($val, self::ALLOWED_GENERATION_MODES, true) ? $val : 'business_only';
    }

    protected function resolveFieldBooleanMetadata(EDataField $field, string $defReference): bool
    {
        $meta = $field->eMetadata->first(
            static fn (EMetadatum $m): bool => $m->eMetadataDefinition?->reference === $defReference
        );

        return (bool) ($meta?->value_boolean ?? false);
    }

    protected function hasEditHasManyOnModel(EModel $model, string $relationName): bool
    {
        $field = $model->eDataFields->first(static fn (EDataField $f): bool => $f->name === $relationName);

        return $field ? $this->resolveFieldBooleanMetadata($field, 'editHasMany') : false;
    }

    /**
     * @return array<string, mixed>
     * @throws BlException
     */
    protected function buildTypedValuePayload(EMetadataDefinition $def, mixed $raw): array
    {
        $type = ucfirst(strtolower((string) $def->type));

        if ($type === FieldTypeEnum::BOOLEAN->value) {
            $bool = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($bool === null) {
                throw new BlException(__('Valeur booléenne attendue pour :ref.', ['ref' => $def->reference]));
            }
            return ['value_boolean' => $bool];
        }

        if ($type === FieldTypeEnum::INTEGER->value) {
            return ['value_integer' => (int) $raw];
        }

        if ($type === FieldTypeEnum::FLOAT->value) {
            return ['value_float' => (float) $raw];
        }

        if ($type === FieldTypeEnum::JSON->value) {
            $jsonStr = is_string($raw) ? trim($raw) : json_encode($raw, JSON_UNESCAPED_UNICODE);
            json_decode((string) $jsonStr);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new BlException(__('JSON invalide pour :ref.', ['ref' => $def->reference]));
            }
            return ['value_json' => $jsonStr];
        }

        if ($type === FieldTypeEnum::ENUM->value) {
            return ['value_enum' => (string) $raw];
        }

        if ($type === FieldTypeEnum::TEXT->value || $type === 'Object') {
            return ['value_text' => (string) $raw];
        }

        return ['value_string' => (string) $raw];
    }
}
