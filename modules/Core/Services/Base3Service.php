<?php
// Gapp v3

namespace Modules\Core\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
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

/**
 * Socle abstrait des services métier V3, indépendant de BaseService et sans couplage ViewStateService,
 * tout en préservant la compatibilité complète avec les hooks, règles, filtres et traits Gapp existants.
 *
 * @gapp-version V3
 */
abstract class Base3Service implements ServiceInterface
{
    use ClassResolverTrait;
    use CrudCreateTrait;
    use CrudDeleteTrait;
    use CrudEditTrait;
    use CrudReadTrait;
    use CrudTrait;
    use CrudUpdateTrait;
    use FilterTrait;
    use HandleThrowableTrait;
    use JobTrait;
    use MessageTrait;
    use OrdreTraite;
    use QueryBuilderTrait;
    use RelationTrait;
    use SortTrait;
    use StatelessQueryTrait;

    protected Model $model;
    public string $modelName;
    public ?string $moduleName = null;
    protected int $paginationLimit = 25;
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

        return $item;
    }

    /**
     * Retourne les enregistrements filtrés pour un couple champ/valeur sans passer par `allQuery()` / ViewState.
     */
    public function getData(string $filter, $value)
    {
        return $this->model::withScope(function () use ($filter, $value) {
            $query = $this->defaultSort($this->model->newQuery());
            $this->filter($query, $this->model, [$filter => $value]);

            return $query->get();
        });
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
        $roleName = Auth::user()?->roles()->pluck('name')->first();
        if (!$roleName) {
            return [];
        }

        $roleMap = $this->editableFieldsByRoles();

        $restricted = collect($roleMap)
            ->filter(static fn (array $roles) => in_array($roleName, $roles, true))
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

        foreach ($payload as $field => $value) {
            if (array_key_exists($field, $map)) {
                $isAllowed = $user && method_exists($user, 'hasAnyRole')
                    ? $user->hasAnyRole($map[$field])
                    : false;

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
                $data[$field] = $value;
            }
        }

        $labelSource = $this->labelAttribute !== ''
            ? $item->getAttribute($this->labelAttribute)
            : (string) $item;
        $data['label'] = $labelSource !== null && $labelSource !== '' ? (string) $labelSource : (string) $item;

        foreach ($this->manyToOneMeta as $relation => $displayField) {
            $related = $item->getRelationValue($relation);
            $data["{$relation}_{$displayField}"] = $related
                ? ($related->getAttribute($displayField) ?? (string) $related)
                : null;
        }

        foreach ($this->manyToManyMeta as $relation => $displayField) {
            $collection = $item->getRelationValue($relation) ?? collect();
            $data[$relation] = $collection
                ->pluck('id')
                ->map(static fn ($id) => (int) $id)
                ->values()
                ->all();

            $data["{$relation}_items"] = $collection
                ->map(static fn ($related) => [
                    'id' => (int) $related->getKey(),
                    $displayField => $related->getAttribute($displayField) ?? (string) $related,
                ])
                ->values()
                ->all();
        }

        $data['updated_at'] = $item->updated_at?->toISOString();

        return $data;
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
     * Retourne un objet no-op compatible avec l'interface de lecture de ViewStateService.
     */
    protected function createStatelessViewStateStub(): object
    {
        return new class {
            public function getScopeVariables(?string $model = null): array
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
        };
    }
}
