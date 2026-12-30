<?php


namespace Modules\Core\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Events\EntityLifecycleEvent;
use Modules\PkgAutorisation\Models\User;
use Modules\Core\App\Helpers\ValidationRuleConverter;
use Modules\Core\App\Manager\JobManager;
use Modules\Core\Services\Contracts\ServiceInterface;
use Modules\Core\Services\Traits\ClassResolverTrait;
use Modules\Core\Services\Traits\CrudCreateTrait;
use Modules\Core\Services\Traits\CrudDeleteTrait;
use Modules\Core\Services\Traits\CrudEditTrait;
use Modules\Core\Services\Traits\CrudReadTrait;
use Modules\Core\Services\Traits\CrudTrait;
use Modules\Core\Services\Traits\CrudUpdateTrait;
use Modules\Core\Services\Traits\FilterTrait;
use Modules\Core\Services\Traits\HandleThrowableTrait;
use Modules\Core\Services\Traits\JobTrait;
use Modules\Core\Services\Traits\MessageTrait;
use Modules\Core\Services\Traits\OrdreTraite;
use Modules\Core\Services\Traits\QueryBuilderTrait;
use Modules\Core\Services\Traits\RelationTrait;
use Modules\Core\Services\Traits\SortTrait;
use Modules\Core\Services\Traits\StatelessQueryTrait;
use Modules\Core\Services\Traits\StatsTrait;

/**
 * Socle abstrait des services métier V3, indépendant de BaseService et sans couplage ViewStateService,
 * tout en préservant la compatibilité complète avec les hooks, règles, filtres et traits Gapp existants.
 *
 * @gapp-version V3
 */
abstract class Base3Service implements ServiceInterface
{
    use ClassResolverTrait;
    use CrudCreateTrait {
        create as protected crudCreate;
    }
    use CrudDeleteTrait {
        destroy as protected crudDestroy;
    }
    use CrudEditTrait;
    use CrudReadTrait;
    use CrudTrait;
    use CrudUpdateTrait {
        update as protected crudUpdate;
        updateOnlyExistanteAttribute as protected crudUpdateOnlyExistanteAttribute;
    }
    use FilterTrait;
    use HandleThrowableTrait;
    use JobTrait;
    use MessageTrait;
    use OrdreTraite;
    use QueryBuilderTrait;
    use RelationTrait;
    use SortTrait;
    use StatelessQueryTrait;
    use StatsTrait;

    protected Model $model;
    public string $modelName;
    public ?string $moduleName = null;
    protected int $paginationLimit = 25;
    protected ?int $tableRefreshInterval = 30000;
    protected ?int $totalFilteredCount = null;
    protected string $title = '';
    protected ?string $ordreGroupColumn = null;

    /**
     * Proxy stateless no-op assurant la compatibilité si un filtre ou hook existant
     * interroge `$this->viewState->getScopeVariables(...)` sans dépendre de ViewStateService.
     */
    protected object $viewState;

    /**
     * Relations à charger systématiquement en liste pour éviter les requêtes N+1.
     *
     * @var array<int, string>
     */
    protected array $index_with_relations = [];

    /**
     * Définitions des filtres initialisées par `initFieldsFilterable()`.
     *
     * @var array<int, array<string, mixed>>
     */
    protected array $fieldsFilterable = [];

    /**
     * Colonnes recherchables et éditables par défaut.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [];

    /**
     * Relations ManyToMany déclarées modifiables en masse (ex: `['tags']`).
     *
     * @var array<int, string>
     */
    protected array $manyToManyFields = [];

    /**
     * Attributs booléens à caster lors de la sérialisation JSON.
     *
     * @var array<int, string>
     */
    protected array $booleanFields = [];

    /**
     * Attributs Date/DateTime à formater en `Y-m-d H:i` lors de la sérialisation JSON.
     *
     * @var array<int, string>
     */
    protected array $dateTimeFields = [];

    /**
     * Relations BelongsTo à exposer sous forme `<relation>_<displayField>` (ex: `['categorie' => 'nom']`).
     *
     * @var array<string, string>
     */
    protected array $manyToOneMeta = [];

    /**
     * Relations BelongsToMany à exposer sous forme d'IDs et de pastilles `<relation>_items` (ex: `['tags' => 'nom']`).
     *
     * @var array<string, string>
     */
    protected array $manyToManyMeta = [];

    /**
     * Attribut utilisé comme libellé principal (`label`) de l'entité sérialisée.
     */
    protected string $labelAttribute = '';

    /**
     * Champs autorisés en édition inline dans le DataGrid V3.
     *
     * @var array<int, string>
     */
    protected array $inlineEditableFields = [];

    /**
     * Type d'éditeur inline par champ (`string`, `boolean`, `date`, `datetime`, `select`, `richtext`).
     *
     * @var array<string, string>
     */
    protected array $inlineFieldTypes = [];

    /**
     * Champs en lecture seule (exclus de l'édition formulaire et de l'édition inline).
     *
     * @var array<int, string>
     */
    protected array $readOnlyFields = [];

    /**
     * Champs non modifiables après création (verrouillés en édition et bloqués en `update()`).
     *
     * @var array<int, string>
     */
    protected array $immutableOnEditFields = [];

    /**
     * Active l'émission d'`EntityLifecycleEvent` après création/mise à jour/suppression.
     */
    protected bool $emitLifecycleEvents = false;

    /**
     * Table des traitements nommés (`handler_name => 'methodName'`) invoqués par `dataCalcul()`.
     *
     * @var array<string, string>
     */
    protected array $namedHandlers = [];

    /**
     * Initialise le service stateless sans instancier ViewStateService.
     */
    public function __construct(Model $model)
    {
        $this->model = $model;
        $this->modelName = lcfirst(class_basename($model));

        $parts = explode('\\', get_class($model));
        $this->moduleName = $parts[1] ?? null;

        $this->viewState = $this->createStatelessViewStateStub();
    }

    /**
     * Pagination stateless compatible avec le contrat `ServiceInterface::paginate()`.
     *
     * @param array<string, mixed> $params
     * @param array<int, string>   $withCount
     * @param array<int, string>   $columns
     */
    public function paginate(
        array $params = [],
        int $perPage = 0,
        array $withCount = [],
        array $columns = ['*']
    ) {
        return $this->paginateStateless($params, $perPage, $withCount, $columns);
    }

    /**
     * Hydrate une nouvelle instance de modèle uniquement depuis `$data` sans dépendre de ViewState.
     *
     * @param array<string, mixed> $data
     */
    public function createInstance(array $data = [])
    {
        $item = $this->model::make();

        foreach ($data as $key => $value) {
            if ($item->isFillable($key)) {
                $item->{$key} = $value;
                $item->loadBelongsToRelations();
            }
        }

        if (property_exists($item, 'manyToMany')) {
            foreach ($item->manyToMany as $relationConfig) {
                $relation = $relationConfig['relation'];
                if (isset($data[$relation]) && is_array($data[$relation])) {
                    $item->setRelation($relation, collect($data[$relation]));
                }
            }
        }

        foreach ($this->getSystemContextDefaults() as $field => $value) {
            if (empty($data[$field])) {
                $item->{$field} = $value;
            }
        }

        return $item;
    }

    /**
     * Retourne les enregistrements filtrés pour un couple champ/valeur sans passer par `allQuery()` / ViewState.
     */
    public function getData(string $filter, $value)
    {
        return $this->model::withScope(function () use ($filter, $value) {
            $query = $this->defaultSort(
                $this->applySystemContextScope($this->applyOwnershipScope($this->model->newQuery()))
            );
            if (method_exists($this->model, 'sysColor')) {
                $query->with('sysColor');
            }
            $this->filter($query, $this->model, [$filter => $value]);

            return $query->get();
        });
    }

    /**
     * Retourne tous les enregistrements visibles par l'utilisateur courant (OwnedByUser appliqué).
     */
    public function all(array $columns = ['*']): Collection
    {
        return $this->model->withScope(
            fn () => $this->defaultSort(
                $this->applySystemContextScope($this->applyOwnershipScope($this->model->newQuery()))
            )->get($columns)
        );
    }

    /**
     * Compte les enregistrements visibles par l'utilisateur courant (OwnedByUser appliqué).
     */
    public function count(): int
    {
        return $this->model->withScope(
            fn () => $this->applySystemContextScope($this->applyOwnershipScope($this->model->newQuery()))->count()
        );
    }

    /**
     * Extrait les valeurs distinctes d'un filtre relationnel dans le périmètre OwnedByUser courant.
     *
     * @return array<int, mixed>
     */
    public function getAvailableFilterValues(string $relationPath): array
    {
        return $this->model->withScope(function () use ($relationPath) {
            $query = $this->applySystemContextScope($this->applyOwnershipScope($this->model->newQuery()))->toBase();
            $column = $this->applyDynamicJoins($query, $relationPath);
            $query->select($column);

            return $query
                ->reorder()
                ->distinct()
                ->pluck($column)
                ->filter()
                ->unique()
                ->values()
                ->all();
        });
    }

    /**
     * Indique si le service doit filtrer ses requêtes selon `OwnedByUser` pour l'utilisateur connecté.
     */
    public function shouldScopeByOwnership(): bool
    {
        $user = Auth::user();
        if (!$user || empty($this->model->isOwnedByUser) || empty($this->model->ownerRelationPath)) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('root')) {
            return false;
        }

        $table = method_exists($this->model, 'getTable') ? (string) $this->model->getTable() : '';
        if (
            !in_array($table, ['profiles', 'widget_utilisateurs'], true)
            && method_exists($user, 'hasRole')
            && $user->hasRole(\Modules\PkgAutorisation\Models\Role::RESPONSABLE_FORMATION_ROLE)
        ) {
            return false;
        }

        return true;
    }

    /**
     * Applique la contrainte `OwnedByUser` sur une requête Eloquent de façon stateless.
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        if (!$this->shouldScopeByOwnership()) {
            return $query;
        }

        $user = Auth::user();
        if (method_exists($this->model, 'scopeOwnedBy')) {
            return $query->ownedBy($user);
        }

        $paths = array_values(array_filter(array_map('trim', explode(',', (string) $this->model->ownerRelationPath))));
        if (empty($paths)) {
            return $query;
        }

        return $query->where(function (Builder $ownerQuery) use ($paths, $user) {
            foreach ($paths as $index => $path) {
                $method = $index === 0 ? 'whereHas' : 'orWhereHas';
                $ownerQuery->{$method}($path, function (Builder $q) use ($user) {
                    $q->where($q->getModel()->getTable() . '.id', $user->id);
                });
            }
        });
    }

    /**
     * Déduit les valeurs par défaut et champs verrouillés à la création pour un modèle `OwnedByUser`
     * ainsi que l'année de formation en cours déterminée par le système.
     *
     * @return array{defaults: array<string, mixed>, lockedFields: array<int, string>}
     */
    public function getOwnedDefaultValues(): array
    {
        $defaults = [];
        $lockedFields = [];

        if ($this->shouldScopeByOwnership()) {
            $user = Auth::user();
            $fillable = $this->model->getFillable();
            $manyToOne = property_exists($this->model, 'manyToOne') && is_array($this->model->manyToOne)
                ? $this->model->manyToOne
                : [];

            $paths = array_values(array_filter(array_map('trim', explode(',', (string) $this->model->ownerRelationPath))));

            foreach ($paths as $path) {
                $firstSegment = explode('.', $path)[0] ?? '';
                if ($firstSegment === '') {
                    continue;
                }

                $foreignKey = $manyToOne[$firstSegment]['foreign_key'] ?? (Str::snake($firstSegment) . '_id');
                if (!in_array($foreignKey, $fillable, true)) {
                    continue;
                }

                if ($firstSegment === 'user') {
                    $defaults[$foreignKey] = (int) $user->id;
                    $lockedFields[] = $foreignKey;
                } elseif (method_exists($user, $firstSegment) && $user->{$firstSegment}) {
                    $defaults[$foreignKey] = (int) $user->{$firstSegment}->getKey();
                    $lockedFields[] = $foreignKey;
                }
            }
        }

        foreach ($this->getSystemContextDefaults() as $field => $value) {
            $defaults[$field] = $value;
            $lockedFields[] = $field;
        }

        return [
            'defaults' => $defaults,
            'lockedFields' => array_values(array_unique($lockedFields)),
        ];
    }

    /**
     * Retourne la liste des scopes système contextuels applicables au modèle.
     *
     * Si `$model->systemContextScopes` est vide mais que la table (hors `annee_formations`)
     * possède `annee_formation_id` dans `$fillable`, applique un scope implicite de transition.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSystemContextScopes(): array
    {
        if (property_exists($this->model, 'systemContextScopes')
            && is_array($this->model->systemContextScopes)
            && !empty($this->model->systemContextScopes)
        ) {
            return $this->model->systemContextScopes;
        }

        $table = $this->model->getTable();
        if ($table !== 'annee_formations' && in_array('annee_formation_id', $this->model->getFillable(), true)) {
            return [[
                'key' => 'annee_formation',
                'column' => 'annee_formation_id',
                'relationPath' => null,
                'resolver' => ActiveAnneeFormationService::class . '::resolveActiveId',
                'autoFilter' => true,
                'autoAssignOnCreate' => true,
                'immutableOnUpdate' => true,
                'hideInFilters' => true,
                'hideInForm' => true,
            ]];
        }

        return [];
    }

    /**
     * Résout la valeur courante d'un scope système contextuel.
     *
     * @param array<string, mixed> $scope
     */
    protected function resolveSystemContextValue(array $scope): mixed
    {
        if (ActiveAnneeFormationService::isScopeSuspended()) {
            return null;
        }

        $resolver = $scope['resolver'] ?? null;
        if ($resolver === null) {
            return null;
        }

        try {
            if (is_string($resolver) && str_contains($resolver, '::')) {
                [$class, $method] = explode('::', $resolver, 2);
                if (class_exists($class) && method_exists($class, $method)) {
                    return $class::$method();
                }

                return null;
            }

            if (is_callable($resolver)) {
                return $resolver();
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    /**
     * Applique les filtres de contexte système sur une requête Eloquent.
     */
    public function applySystemContextScope(Builder $query): Builder
    {
        if (ActiveAnneeFormationService::isScopeSuspended()) {
            return $query;
        }

        foreach ($this->getSystemContextScopes() as $scope) {
            if (empty($scope['autoFilter'])) {
                continue;
            }

            $column = (string) ($scope['column'] ?? '');
            if ($column === '') {
                continue;
            }

            $value = $this->resolveSystemContextValue($scope);
            if ($value === null || $value === '') {
                continue;
            }

            $relationPath = trim((string) ($scope['relationPath'] ?? ''));
            if ($relationPath === '') {
                $table = $query->getModel()->getTable();
                $query->where("{$table}.{$column}", $value);
                continue;
            }

            $query->whereHas($relationPath, function (Builder $relationQuery) use ($column, $value): void {
                $relationTable = $relationQuery->getModel()->getTable();
                $relationQuery->where("{$relationTable}.{$column}", $value);
            });
        }

        return $query;
    }

    /**
     * Retourne les valeurs par défaut issues des scopes système directs (`autoAssignOnCreate`).
     *
     * @return array<string, mixed>
     */
    public function getSystemContextDefaults(): array
    {
        $defaults = [];

        foreach ($this->getSystemContextScopes() as $scope) {
            if (!empty($scope['relationPath']) || empty($scope['autoAssignOnCreate'])) {
                continue;
            }

            $column = (string) ($scope['column'] ?? '');
            if ($column === '') {
                continue;
            }

            $value = $this->resolveSystemContextValue($scope);
            if ($value !== null && $value !== '') {
                $defaults[$column] = $value;
            }
        }

        return $defaults;
    }

    /**
     * Force les valeurs de contexte système lors de la création (`autoAssignOnCreate`).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function enforceSystemContextOnCreate(array $data): array
    {
        if (ActiveAnneeFormationService::isScopeSuspended()) {
            return $data;
        }

        foreach ($this->getSystemContextDefaults() as $column => $value) {
            $data[$column] = $value;
        }

        return $data;
    }

    /**
     * Empêche la modification côté client des colonnes protégées (`immutableOnUpdate`).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function enforceSystemContextOnUpdate(array $data, ?Model $model = null): array
    {
        if (ActiveAnneeFormationService::isScopeSuspended()) {
            return $data;
        }

        foreach ($this->getSystemContextScopes() as $scope) {
            if (!empty($scope['relationPath']) || empty($scope['immutableOnUpdate'])) {
                continue;
            }

            $column = (string) ($scope['column'] ?? '');
            if ($column !== '' && array_key_exists($column, $data)) {
                unset($data[$column]);
            }
        }

        return $data;
    }

    /**
     * Résout l'identifiant de l'année de formation active (conservé pour compatibilité).
     */
    protected function resolveCurrentAnneeFormationId(): ?int
    {
        return $this->getSystemContextDefaults()['annee_formation_id'] ?? null;
    }

    /**
     * Renvoie les champs recherchables déclarés sur le service.
     *
     * @return array<int, string>
     */
    public function getFieldsSearchable(): array
    {
        return $this->fieldsSearchable;
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle (`champ => [roles...]`).
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [];
    }

    /**
     * Renvoie les champs autorisés en édition selon les rôles, en incluant les relations `manyToManyFields`.
     *
     * @return array<int, string>
     */
    public function getFieldsEditable(): array
    {
        $user = Auth::user();
        if (!$user) {
            return [];
        }

        $isRoot = method_exists($user, 'hasRole') && $user->hasRole('root');
        $userRoles = method_exists($user, 'getRoleNames')
            ? $user->getRoleNames()->all()
            : $user->roles()->pluck('name')->all();

        if (!$isRoot && empty($userRoles)) {
            return [];
        }

        $roleMap = $this->editableFieldsByRoles();

        $restricted = collect($roleMap)
            ->filter(static fn (array $roles) => $isRoot || count(array_intersect($userRoles, $roles)) > 0)
            ->keys();

        $defaults = collect($this->fieldsSearchable)
            ->reject(static fn (string $field) => array_key_exists($field, $roleMap));

        $manyToMany = collect($this->manyToManyFields)
            ->reject(static fn (string $field) => array_key_exists($field, $roleMap));

        return $restricted
            ->merge($defaults)
            ->merge($manyToMany)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Renvoie les colonnes autorisées au tri dynamique.
     *
     * @return array<int, string>
     */
    public function getFieldsSortable(): array
    {
        $dynamicAttributes = array_keys($this->model->getDynamicAttributes());

        return array_merge($this->fieldsSearchable, $dynamicAttributes, ['created_at', 'updated_at']);
    }

    /**
     * Nettoie un payload entrant en fonction de la matrice `editableFieldsByRoles()`.
     *
     * @param array<string, mixed> $payload
     * @return array{0: array<string, mixed>, 1: array<int, string>, 2: array<string, string>}
     */
    public function sanitizePayloadByRoles(array $payload, $model, ?Authenticatable $user): array
    {
        $map = $this->editableFieldsByRoles();
        $kept = [];
        $removed = [];
        $sanitized = $model ? ($model->getAttributes() ?? []) : [];

        $isRoot = $user && method_exists($user, 'hasRole') && $user->hasRole('root');

        foreach ($payload as $field => $value) {
            if (array_key_exists($field, $map)) {
                $isAllowed = $isRoot || ($user && method_exists($user, 'hasAnyRole')
                    ? $user->hasAnyRole($map[$field])
                    : false);

                if ($isAllowed) {
                    $sanitized[$field] = $value;
                    $kept[] = $field;
                } else {
                    $removed[$field] = 'role';
                    if ($model) {
                        $sanitized[$field] = $model->getAttribute($field);
                    } else {
                        unset($sanitized[$field]);
                    }
                }
            } else {
                $sanitized[$field] = $value;
                $kept[] = $field;
            }
        }

        return [$sanitized, $kept, $removed];
    }

    /**
     * Sérialise une entité Eloquent au format JSON uniforme attendu par `gapp-ui`.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $relationsToLoad = array_values(array_unique(array_merge(
            array_keys($this->manyToOneMeta),
            array_keys($this->manyToManyMeta)
        )));

        if (!empty($relationsToLoad)) {
            $item->loadMissing($relationsToLoad);
        }

        $data = ['id' => $item->getKey()];

        foreach ($item->getFillable() as $field) {
            $value = $item->getAttribute($field);

            if (in_array($field, $this->booleanFields, true)) {
                $data[$field] = (bool) $value;
            } elseif (in_array($field, $this->dateTimeFields, true)) {
                $data[$field] = $value ? Carbon::parse($value)->format('Y-m-d H:i') : null;
            } elseif (str_ends_with($field, '_id')) {
                $data[$field] = $value !== null && $value !== '' ? (int) $value : null;
            } else {
                $data[$field] = $this->resolveScalarOrEnumValue($value);
            }
        }

        $rawLabelSource = $this->labelAttribute !== ''
            ? $item->getAttribute($this->labelAttribute)
            : (string) $item;
        $labelSource = $this->resolveScalarOrEnumValue($rawLabelSource, true);
        $toString = trim((string) $item);
        $data['label'] = $labelSource !== null && $labelSource !== '' ? (string) $labelSource : $toString;
        $data['toString'] = $toString !== '' ? $toString : $data['label'];

        foreach ($this->manyToOneMeta as $relation => $displayField) {
            $related = $item->getRelationValue($relation);
            $data["{$relation}_{$displayField}"] = $related
                ? $this->resolveScalarOrEnumValue($related->getAttribute($displayField) ?? (string) $related, true)
                : null;
            $data["{$relation}_toString"] = $related ? trim((string) $related) : null;

            if ($related instanceof Model) {
                if ($related->getAttribute('hex') !== null) {
                    $data["{$relation}_hex"] = $related->getAttribute('hex');
                    $data["{$relation}_color_slug"] = SysColorThemeResolver::resolveSlug($related);
                }
                if (method_exists($related, 'sysColor')) {
                    $related->loadMissing('sysColor');
                    $data["{$relation}_color"] = $related->sysColor?->hex;
                    $data["{$relation}_color_slug"] = SysColorThemeResolver::resolveSlug($related->sysColor);
                }
            }
        }

        if ($item->getAttribute('hex') !== null && !array_key_exists('color_slug', $data)) {
            $data['color_slug'] = SysColorThemeResolver::resolveSlug($item);
        }

        foreach ($this->manyToManyMeta as $relation => $displayField) {
            $collection = $item->getRelationValue($relation) ?? collect();
            $data[$relation] = $collection
                ->pluck('id')
                ->map(static fn ($id) => (int) $id)
                ->values()
                ->all();

            $data["{$relation}_items"] = $collection
                ->map(fn ($related) => [
                    'id' => (int) $related->getKey(),
                    $displayField => $this->resolveScalarOrEnumValue(
                        $related->getAttribute($displayField) ?? (string) $related,
                        true
                    ),
                ])
                ->values()
                ->all();
        }

        $data['updated_at'] = $item->updated_at?->toISOString();

        return $data;
    }

    /**
     * Convertit un Enum PHP (BackedEnum / UnitEnum) en valeur scalaire ou libellé lisible.
     */
    protected function resolveScalarOrEnumValue(mixed $value, bool $preferLabel = false): mixed
    {
        if ($value instanceof \BackedEnum) {
            return ($preferLabel && method_exists($value, 'label'))
                ? $value->label()
                : $value->value;
        }

        if ($value instanceof \UnitEnum) {
            return ($preferLabel && method_exists($value, 'label'))
                ? $value->label()
                : $value->name;
        }

        return $value;
    }

    public function getCrudJobToken(): ?string
    {
        return app()->bound('current_crud_job_token')
            ? app('current_crud_job_token')
            : null;
    }

    public function setCrudJobToken($crudJobToken): void
    {
        app()->instance('current_crud_job_token', $crudJobToken);
    }

    protected function authorize(string $ability, mixed $entity): void
    {
        if (Gate::denies($ability, $entity)) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à effectuer cette action ({$ability}).");
        }
    }

    public function etag($entity): string
    {
        $ver = optional($entity->updated_at)->timestamp ?? 0;

        return $this->modelName . '-' . $entity->id . '-' . $ver . '"';
    }

    /**
     * Retourne les badges statistiques affichés dans l'en-tête DataGrid V3.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getIndexStats(): array
    {
        $total = $this->totalFilteredCount !== null ? $this->totalFilteredCount : $this->count();

        return [
            [
                'icon' => 'fas fa-database',
                'label' => __('Total'),
                'code' => 'total',
                'value' => $total,
            ],
        ];
    }

    /**
     * Retourne la liste des champs autorisés à l'édition inline selon les rôles.
     *
     * @return array<int, string>
     */
    public function getInlineFieldsEditable(): array
    {
        if (empty($this->inlineEditableFields)) {
            return [];
        }

        $editable = array_intersect(
            $this->inlineEditableFields,
            $this->getFieldsEditable()
        );

        $excluded = array_merge($this->readOnlyFields, $this->immutableOnEditFields);
        if (!empty($excluded)) {
            $editable = array_diff($editable, $excluded);
        }

        return array_values($editable);
    }

    /**
     * Retourne la liste des champs non modifiables après création (`immutableOnEdit`).
     *
     * @return array<int, string>
     */
    public function getImmutableOnEditFields(): array
    {
        return $this->immutableOnEditFields;
    }

    /**
     * Vérifie que les champs déclarés immuables après création ne sont pas modifiés lors d'un `update()`.
     *
     * @throws BlException
     */
    protected function assertImmutableOnEditFields($idOrItem, array $data): void
    {
        if (empty($this->immutableOnEditFields)) {
            return;
        }

        $entity = is_object($idOrItem) ? $idOrItem : $this->find((int) $idOrItem);
        if (!$entity) {
            return;
        }

        foreach ($this->immutableOnEditFields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $incoming = $data[$field] === '' ? null : $data[$field];
            $original = $entity->getAttribute($field);
            $originalNorm = $original === '' ? null : $original;

            if ((string) ($incoming ?? '') !== (string) ($originalNorm ?? '')) {
                throw new BlException(
                    __('Le champ « :field » ne peut pas être modifié après création.', ['field' => $field])
                );
            }
        }
    }

    // -------------------------------------------------------------------------
    // Lifecycle Hooks typés (surchargeables dans les classes `*Service` enfants)
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $data
     */
    protected function beforeCreate(array &$data): void
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function afterCreate(Model $entity, array $data): void
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function beforeUpdate(Model $entity, array &$data): void
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function afterUpdate(Model $entity, array $data): void
    {
    }

    protected function beforeDelete(Model $entity): void
    {
    }

    protected function afterDelete(Model $entity): void
    {
    }

    /**
     * Point d'accroche typé appelé sur la requête d'index stateless avant recherche/tri/pagination.
     *
     * @param array<string, mixed> $params
     */
    protected function scopeIndexQuery(Builder $query, array $params): void
    {
    }

    /**
     * Émet `EntityLifecycleEvent` uniquement si `$this->emitLifecycleEvents === true`.
     *
     * @param 'created'|'updated'|'deleted' $action
     * @param array<string, mixed> $payload
     */
    protected function dispatchLifecycleEvent(string $action, mixed $entity, array $payload = []): void
    {
        if (!$this->emitLifecycleEvents || !$entity) {
            return;
        }
        event(new EntityLifecycleEvent($action, $this->modelName, $this->moduleName, $entity, $payload));
    }

    public function create(array $data)
    {
        $data = $this->enforceSystemContextOnCreate($data);
        $this->beforeCreate($data);

        $entity = $this->crudCreate($data);
        if ($entity instanceof Model) {
            $this->afterCreate($entity, $data);
            $this->dispatchLifecycleEvent('created', $entity, $data);
        }

        return $entity;
    }

    public function update($idOrItem, array $data)
    {
        $entity = is_object($idOrItem) ? $idOrItem : $this->find((int) $idOrItem);
        $data = $this->enforceSystemContextOnUpdate($data, $entity);
        $this->assertImmutableOnEditFields($idOrItem, $data);
        if ($entity instanceof Model) {
            $this->beforeUpdate($entity, $data);
        }

        $updated = $this->crudUpdate($idOrItem, $data);
        if ($updated instanceof Model) {
            $this->afterUpdate($updated, $data);
            $this->dispatchLifecycleEvent('updated', $updated, $data);
        }

        return $updated;
    }

    public function updateOnlyExistanteAttribute($idOrItem, array $data)
    {
        $entity = is_object($idOrItem) ? $idOrItem : $this->find((int) $idOrItem);
        $data = $this->enforceSystemContextOnUpdate($data, $entity);
        $this->assertImmutableOnEditFields($idOrItem, $data);
        if ($entity instanceof Model) {
            $this->beforeUpdate($entity, $data);
        }

        $updated = $this->crudUpdateOnlyExistanteAttribute($idOrItem, $data);
        if ($updated instanceof Model) {
            $this->afterUpdate($updated, $data);
            $this->dispatchLifecycleEvent('updated', $updated, $data);
        }

        return $updated;
    }

    public function destroy($id)
    {
        $entity = is_object($id) ? $id : $this->find((int) $id);
        if ($entity instanceof Model) {
            $this->beforeDelete($entity);
        }

        $deleted = $this->crudDestroy(is_object($id) ? $id->getKey() : $id);
        if ($deleted instanceof Model) {
            $this->afterDelete($deleted);
            $this->dispatchLifecycleEvent('deleted', $deleted);
        }

        return $deleted;
    }

    /**
     * Formate la métadonnée d'un champ pour l'édition inline en fonction de son type.
     *
     * @param array<string, mixed> $baseMeta
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    protected function computeFieldMeta($entity, string $field, array $baseMeta, string $type, array $extra = []): array
    {
        $rawValue = $entity->getAttribute($field);

        $value = match ($type) {
            'date' => $rawValue ? Carbon::parse($rawValue)->format('Y-m-d') : '',
            'datetime' => $rawValue ? Carbon::parse($rawValue)->format('Y-m-d H:i') : '',
            'boolean' => (bool) $rawValue,
            'select' => $rawValue !== null && $rawValue !== '' ? (string) $rawValue : '',
            default => $rawValue !== null ? (string) $rawValue : '',
        };

        return array_merge($baseMeta, [
            'type' => $type,
            'value' => $value,
        ], $extra);
    }

    /**
     * Construit les métadonnées complètes d'un champ pour l'éditeur inline DataGrid V3.
     *
     * @return array<string, mixed>
     */
    public function buildFieldMeta(Model $entity, string $field, ?string $formRequestClass = null): array
    {
        $rules = $formRequestClass && class_exists($formRequestClass)
            ? (new $formRequestClass())->rules()
            : [];
        $validationRules = $rules[$field] ?? [];
        if (is_string($validationRules)) {
            $validationRules = explode('|', $validationRules);
        }

        $htmlAttrs = ValidationRuleConverter::toHtmlAttributes($validationRules, $entity->toArray());

        $baseMeta = [
            'entity' => $this->modelName,
            'id' => $entity->getKey(),
            'field' => $field,
            'writable' => in_array($field, $this->getInlineFieldsEditable(), true),
            'etag' => $this->etag($entity),
            'schema_version' => 'v3',
            'html_attrs' => $htmlAttrs,
            'validation' => $validationRules,
        ];

        $type = $this->resolveInlineFieldType($field);
        $extra = [];

        if ($type === 'select') {
            $extra['options'] = $this->resolveInlineSelectOptions($entity, $field);
        }

        return $this->computeFieldMeta($entity, $field, $baseMeta, $type, $extra);
    }

    /**
     * Déduit le type d'éditeur inline d'un champ à partir de la configuration du service.
     */
    protected function resolveInlineFieldType(string $field): string
    {
        if (isset($this->inlineFieldTypes[$field])) {
            return $this->inlineFieldTypes[$field];
        }

        if (in_array($field, $this->booleanFields, true)) {
            return 'boolean';
        }

        if (in_array($field, $this->dateTimeFields, true)) {
            return 'datetime';
        }

        if (str_ends_with($field, '_id')) {
            return 'select';
        }

        return 'string';
    }

    /**
     * Résout les options `[{value, label}]` d'une relation BelongsTo pour l'éditeur inline `select`.
     *
     * @return array<int, array{value: string, label: string}>
     */
    protected function resolveInlineSelectOptions(Model $entity, string $field): array
    {
        $rawName = str_ends_with($field, '_id') ? substr($field, 0, -3) : $field;
        $camelName = Str::camel($rawName);
        $relationName = method_exists($entity, $camelName) ? $camelName : $rawName;
        if (!method_exists($entity, $relationName)) {
            return [];
        }

        $relatedModel = $entity->{$relationName}()->getRelated();
        $displayField = $this->manyToOneMeta[$relationName] ?? null;

        $query = $relatedModel::query();
        if (method_exists($relatedModel, 'sysColor')) {
            $query->with('sysColor');
        }

        return $query
            ->get()
            ->map(static function (Model $item) use ($displayField) {
                $option = [
                    'value' => (string) $item->getKey(),
                    'label' => ($displayField && $displayField !== 'id')
                        ? (string) ($item->getAttribute($displayField) ?? (string) $item)
                        : (string) $item,
                ];

                $color = $item->getAttribute('hex')
                    ?? (method_exists($item, 'sysColor') ? $item->sysColor?->hex : null);
                if ($color !== null && $color !== '') {
                    $option['color'] = (string) $color;
                }

                $colorSource = $item->getAttribute('hex') !== null
                    ? $item
                    : (method_exists($item, 'sysColor') ? $item->sysColor : null);
                if ($colorSource !== null) {
                    $option['color_slug'] = SysColorThemeResolver::resolveSlug($colorSource);
                }

                return $option;
            })
            ->values()
            ->all();
    }

    /**
     * Valide et applique un patch inline stateless puis retourne l'entité rafraîchie.
     *
     * @param array<string, mixed> $changes
     */
    public function applyInlinePatch(Model $entity, array $changes, ?string $formRequestClass = null): Model
    {
        $allowed = $this->getInlineFieldsEditable();
        $filtered = Arr::only($changes, $allowed);

        if (empty($filtered)) {
            abort(422, 'Aucun champ autorisé pour l’édition inline.');
        }

        $formRules = $formRequestClass && class_exists($formRequestClass)
            ? (new $formRequestClass())->rules()
            : [];
        $formMessages = $formRequestClass && class_exists($formRequestClass) && method_exists($formRequestClass, 'messages')
            ? (new $formRequestClass())->messages()
            : [];

        $rules = [];
        foreach ($filtered as $field => $value) {
            $fieldRule = $formRules[$field] ?? ['nullable'];
            if (is_string($fieldRule)) {
                $fieldRule = explode('|', $fieldRule);
            }
            $rules[$field] = $fieldRule;

            if (in_array($field, $this->booleanFields, true)) {
                $filtered[$field] = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
            } elseif ($value === '' && in_array('nullable', $fieldRule, true)) {
                $filtered[$field] = null;
            }
        }

        Validator::make($filtered, $rules, $formMessages)->validate();

        $updated = $this->updateOnlyExistanteAttribute($entity->getKey(), $filtered);
        if (!$updated instanceof Model) {
            return $entity->refresh();
        }

        $relations = array_values(array_unique(array_merge(
            array_keys($this->manyToOneMeta),
            array_keys($this->manyToManyMeta)
        )));

        if (!empty($relations)) {
            $updated->loadMissing($relations);
        }

        return $updated;
    }

    /**
     * Formate les valeurs affichées après un patch inline pour les retours compatibles V1/V3.
     *
     * @param array<int, string> $fields
     * @return array<string, array<string, mixed>>
     */
    public function formatDisplayValues(Model $entity, array $fields): array
    {
        $serialized = $this->serializeItem($entity);
        $out = [];

        foreach ($fields as $field) {
            $value = $serialized[$field] ?? null;
            if (str_ends_with($field, '_id')) {
                $rawRelation = substr($field, 0, -3);
                $relation = array_key_exists($rawRelation, $this->manyToOneMeta)
                    ? $rawRelation
                    : Str::camel($rawRelation);
                $displayCol = $this->manyToOneMeta[$relation] ?? null;
                if ($displayCol === 'id') {
                    $text = $serialized["{$relation}_toString"] ?? ($serialized["{$relation}_{$displayCol}"] ?? '—');
                } else {
                    $text = $displayCol ? ($serialized["{$relation}_{$displayCol}"] ?? '—') : (string) ($value ?? '—');
                }
            } elseif (in_array($field, $this->booleanFields, true)) {
                $text = $value ? __('Publié') : __('Brouillon');
            } else {
                $text = $value !== null && $value !== '' ? (string) $value : '—';
            }

            $entry = [
                'text' => $text,
                'value' => $value,
            ];
            if (str_ends_with($field, '_id')) {
                $rawRelation = substr($field, 0, -3);
                $relation = array_key_exists($rawRelation, $this->manyToOneMeta)
                    ? $rawRelation
                    : Str::camel($rawRelation);
                $hex = $serialized["{$relation}_hex"] ?? ($serialized["{$relation}_color"] ?? null);
                if ($hex !== null) {
                    $entry['hex'] = $hex;
                }
            }

            $out[$field] = $entry;
        }

        return $out;
    }

    /**
     * Recalcule les champs dérivés d'un formulaire sans enregistrer en base (`dataCalcul`).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function dataCalcul(array $data): array
    {
        $entity = !empty($data['id'])
            ? ($this->find((int) $data['id']) ?? $this->createInstance())
            : $this->createInstance();

        $fillableData = array_intersect_key($data, array_flip($entity->getFillable()));
        $entity->fill($fillableData);

        $computed = array_intersect_key($entity->toArray(), array_flip($entity->getFillable()));

        // Délégation vers un traitement nommé (`namedHandlers` ou `__handler`)
        $requestedHandler = isset($data['__handler']) ? trim((string) $data['__handler']) : '';
        if ($requestedHandler !== '' && isset($this->namedHandlers[$requestedHandler])) {
            $method = $this->namedHandlers[$requestedHandler];
            if (method_exists($this, $method)) {
                $result = $this->{$method}($computed, $entity, $data);
                if (is_array($result)) {
                    $computed = array_merge($computed, $result);
                }
            }
        }

        return $computed;
    }

    /**
     * Retourne les types de vues supportés par l'écran index V3 (`table`, `widgets`, etc.).
     *
     * @return array<int, array{type: string, label: string, icon: string}>
     */
    public function getViewTypes(): array
    {
        return [
            [
                'type' => 'table',
                'label' => __('Vue Tableau'),
                'icon' => 'fas fa-table',
            ],
            [
                'type' => 'widgets',
                'label' => __('Vue Widgets'),
                'icon' => 'fas fa-th-large',
            ],
        ];
    }

    /**
     * Déduit automatiquement la configuration générique d'affichage en Vue Widgets (`<x-crud-widgets-v3 />`).
     * Surchargeable dans les services enfants sans être obligatoire.
     *
     * @return array<string, mixed>
     */
    public function getWidgetViewConfig(): array
    {
        $fillable = $this->model->getFillable();
        $subtitleField = null;
        foreach (['sous_titre', 'label', 'description', 'contenu', 'resume', 'reference'] as $candidate) {
            if (in_array($candidate, $fillable, true) && $candidate !== $this->labelAttribute) {
                $subtitleField = $candidate;
                break;
            }
        }

        $colorField = null;
        foreach (array_keys($this->manyToOneMeta) as $relation) {
            if (stripos($relation, 'color') !== false) {
                $colorField = "{$relation}_color";
                break;
            }
        }

        $badges = [];
        foreach ($this->manyToOneMeta as $relation => $displayField) {
            $badges[] = [
                'kind' => 'relation',
                'key' => "{$relation}_{$displayField}",
                'color_key' => "{$relation}_color",
            ];
        }
        foreach ($this->manyToManyMeta as $relation => $displayField) {
            $badges[] = [
                'kind' => 'items',
                'key' => "{$relation}_items",
                'display' => $displayField,
            ];
        }
        foreach ($this->booleanFields as $boolField) {
            $transKey = $this->moduleName ? "{$this->moduleName}::{$this->modelName}.{$boolField}" : $boolField;
            $label = __($transKey);
            if ($label === $transKey) {
                $label = ucfirst(str_replace('_', ' ', $boolField));
            }
            $badges[] = [
                'kind' => 'boolean',
                'key' => $boolField,
                'label' => $label,
            ];
        }
        foreach (['section', 'type'] as $tagField) {
            if (in_array($tagField, $fillable, true)) {
                $badges[] = [
                    'kind' => 'enum',
                    'key' => $tagField,
                ];
            }
        }

        $metaFields = [];
        foreach (array_unique(array_merge(['ordre', 'reference'], $this->dateTimeFields)) as $metaKey) {
            if (in_array($metaKey, $fillable, true) && $metaKey !== $subtitleField && $metaKey !== $this->labelAttribute) {
                $metaFields[] = $metaKey;
            }
        }

        return [
            'title_field' => 'label',
            'subtitle_field' => $subtitleField,
            'color_field' => $colorField,
            'icon_field' => in_array('icon', $fillable, true) ? 'icon' : null,
            'default_icon' => 'fas fa-layer-group',
            'badges' => $badges,
            'meta_fields' => $metaFields,
        ];
    }

    /**
     * Retourne la vue partielle associée à un type d'affichage.
     */
    public function getPartialViewName(string $viewType): string
    {
        // [START] Compatibilité V1 -> V3 : bloc à supprimer après migration complète de V1 vers V3
        return $this->moduleName ? "{$this->moduleName}::{$this->modelName}._table" : '_table';
        // [END] Compatibilité V1 -> V3
    }

    /**
     * Exécute un job de mise à jour en masse via `JobManager` pour `BulkEditJob`.
     *
     * @param array<int, int|string> $ids
     * @param array<int, string>     $champsCoches
     * @param array<string, mixed>   $valeursChamps
     */
    public function bulkUpdateJob(string $token, array $ids, array $champsCoches, array $valeursChamps): string
    {
        $jobManager = new JobManager($token, count($ids));
        $editableFields = $this->getFieldsEditable();
        $allowedFields = array_values(array_intersect($editableFields, $champsCoches));

        foreach ($ids as $id) {
            $entity = $this->find((int) $id);
            if ($entity) {
                $this->authorize('update', $entity);

                $data = [];
                foreach ($allowedFields as $field) {
                    if (array_key_exists($field, $valeursChamps)) {
                        $data[$field] = $valeursChamps[$field];
                    }
                }

                $data = $this->enforceSystemContextOnUpdate($data, $entity);

                if (!empty($data)) {
                    $this->updateOnlyExistanteAttribute($id, $data);
                }
            }

            $jobManager->tick();
        }

        return 'done';
    }

    /**
     * Retourne un objet no-op compatible avec l'interface de lecture de ViewStateService.
     */
    protected function createStatelessViewStateStub(): object
    {
        return new class {
            public function getScopeVariables(?string $model = null): array
            {
                return [];
            }

            public function getDataSourceVariables(?string $model = null): array
            {
                return [];
            }

            public function getScopeVariablesTitles(?string $model = null): array
            {
                return [];
            }

            public function getFormVariables(?string $model = null): array
            {
                return [];
            }

            public function getFilterVariables(?string $model = null): array
            {
                return [];
            }

            public function getContextKey(): ?string
            {
                return null;
            }

            public function get(string $key, mixed $default = null): mixed
            {
                return $default;
            }

            public function set(string $key, mixed $value): void
            {
            }

            public function isResetRequested(?string $model = null): bool
            {
                return false;
            }

            public function removeIsResetRequested(?string $contextKey = null, ?string $model = null): void
            {
            }
        };
    }

    /**
     * Retourne l'intervalle d'auto-rafraîchissement (en ms) du tableau V3, ou null pour le désactiver.
     */
    public function getTableRefreshInterval(): ?int
    {
        return $this->tableRefreshInterval;
    }

    /**
     * Calcule une empreinte légère (`COUNT(*)` + `MAX(updated_at)`) pour court-circuiter les polls sans changement.
     *
     * @param array<string, mixed> $params
     */
    public function getRefreshVersionHash(array $params = []): ?string
    {
        try {
            $table = $this->model->getTable();
            $hasUpdatedAt = $this->model->usesTimestamps()
                && \Illuminate\Support\Facades\Schema::hasColumn($table, 'updated_at');

            $query = $this->model->newQuery()->withoutGlobalScopes();
            $row = $hasUpdatedAt
                ? $query->selectRaw('COUNT(*) as aggregate_count, MAX(updated_at) as max_updated_at')->first()
                : $query->selectRaw('COUNT(*) as aggregate_count')->first();

            $signature = [
                'count' => (int) ($row->aggregate_count ?? 0),
                'max_updated_at' => (string) ($row->max_updated_at ?? ''),
                'active_annee_id' => ActiveAnneeFormationService::resolveActiveId(),
                'params' => [
                    'search' => (string) ($params['search'] ?? ''),
                    'sort' => (string) ($params['sort'] ?? ''),
                    'dir' => (string) ($params['dir'] ?? ''),
                    'page' => (int) ($params['page'] ?? 1),
                    'per_page' => (int) ($params['per_page'] ?? $this->paginationLimit),
                    'filters' => $params['filters'] ?? [],
                    'view_type' => (string) ($params['view_type'] ?? ''),
                ],
                'user_id' => Auth::id(),
            ];

            return md5((string) json_encode($signature));
        } catch (\Throwable) {
            return null;
        }
    }
}
