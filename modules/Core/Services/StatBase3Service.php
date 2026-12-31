<?php

namespace Modules\Core\Services;

use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\StatRecord;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\DTO\StatScope;
use Modules\PkgStatistiques\Services\StatEngine;

/**
 * Socle abstrait des projections Gapp en lecture seule (`storage_driver: stat`),
 * alimenté exclusivement par `PkgStatistiques` (`StatEngine` + `StatVersionResolver`)
 * et 100 % compatible avec `CrudController` et les vues ActiveUI (`gapp make:crud`).
 *
 * Règle inviolable : Zéro requête SQL directe et zéro écriture (`create`/`update`/`destroy` refusés).
 */
abstract class StatBase3Service
{
    protected string $statProviderKey = '';
    public string $modelName = 'statRecord';
    public ?string $moduleName = null;
    protected string $labelAttribute = 'id';
    protected int $paginationLimit = 25;
    protected ?int $tableRefreshInterval = null;
    protected string $title = '';

    /** @var array<int, string> */
    protected array $statFields = [];

    /** @var array<int, string> */
    protected array $fieldsSearchable = [];

    /** @var array<int, string> */
    protected array $booleanFields = [];

    /** @var array<int, string> */
    protected array $dateTimeFields = [];

    /** @var array<int, string> */
    protected array $index_with_relations = [];

    /** @var array<int, array<string, mixed>> */
    protected array $fieldsFilterable = [];

    /** @var array<int, string> */
    protected array $invalidationDomains = [];

    protected ?StatScope $explicitScope = null;

    public function __construct()
    {
        // Hook d'initialisation pour les sous-classes générées
    }

    public function statProviderKey(): string
    {
        return $this->statProviderKey;
    }

    public function withScope(StatScope $scope): static
    {
        $clone = clone $this;
        $clone->explicitScope = $scope;

        return $clone;
    }

    /**
     * Résout le `StatScope` courant depuis le scope injecté ou le contexte HTTP authentifié.
     *
     * @param  array<string, mixed>  $params
     */
    protected function resolveStatScope(array $params = []): StatScope
    {
        if ($this->explicitScope !== null) {
            return $this->explicitScope;
        }

        $filters = is_array($params['filters'] ?? null) ? $params['filters'] : [];
        $filiereIds = $this->extractIntIds($filters['filiere_id'] ?? request()->query('filiere_id'));
        $groupeIds = $this->extractIntIds($filters['groupe_id'] ?? request()->query('groupe_id'));
        $projetIds = $this->extractIntIds($filters['projet_id'] ?? request()->query('projet_id'));

        $user = Auth::user();
        $role = 'guest';
        $userId = null;
        $formateurId = null;
        $apprenantId = null;

        if ($user instanceof User) {
            $userId = (int) $user->id;
            $activeRole = app(ActiveRoleService::class)->getActiveRole($user);
            $role = $activeRole ?: ($user->roles->first()?->name ?? 'guest');

            if ($role === Role::FORMATEUR_ROLE || $role === Role::ADMIN_FORMATEUR_ROLE) {
                $formateurId = $user->formateur?->id ? (int) $user->formateur->id : null;
            } elseif ($role === Role::APPRENANT_ROLE) {
                $apprenantId = $user->apprenant?->id ? (int) $user->apprenant->id : null;
            }
        }

        return new StatScope(
            role: $role,
            userId: $userId,
            formateurId: $formateurId,
            apprenantId: $apprenantId,
            filiereIds: $filiereIds,
            groupeIds: $groupeIds,
            projetIds: $projetIds,
            dateReference: Carbon::today()->toDateString(),
        );
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function resolveMetric(array $params = []): StatMetricResult
    {
        $key = trim($this->statProviderKey);
        if ($key === '') {
            throw new BlException('statProviderKey non configuré sur ' . static::class);
        }

        return app(StatEngine::class)->resolve($key, $this->resolveStatScope($params));
    }

    /**
     * Retourne les lignes normalisées (`rows`) produites par le `StatProvider`.
     *
     * @param  array<string, mixed>  $params
     * @return array<int, array<string, mixed>>
     */
    protected function loadRawRows(array $params = []): array
    {
        $result = $this->resolveMetric($params);
        $rows = $result->payload['rows'] ?? [];
        if (!is_array($rows)) {
            return [];
        }

        return array_values(array_filter($rows, 'is_array'));
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function hydrateRecord(array $row): StatRecord
    {
        return new StatRecord($row, $this->modelName, $this->labelAttribute);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, StatRecord>
     */
    public function all(array $params = []): Collection
    {
        return collect($this->loadRawRows($params))->map(fn (array $row) => $this->hydrateRecord($row));
    }

    /**
     * @return Collection<int, StatRecord>
     */
    public function allForSelect(): Collection
    {
        return $this->all();
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return Collection<int, StatRecord>
     */
    public function getByIds(array $ids): Collection
    {
        $set = array_map('strval', $ids);

        return $this->all()->filter(fn (StatRecord $r) => in_array((string) $r->getKey(), $set, true))->values();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createInstance(array $data = []): StatRecord
    {
        return $this->hydrateRecord($data);
    }

    public function find(int|string $id): ?StatRecord
    {
        $needle = (string) $id;

        return $this->all()->first(fn (StatRecord $r) => (string) $r->getKey() === $needle);
    }

    public function edit(int|string $id): ?StatRecord
    {
        return $this->find($id);
    }

    /**
     * Pagination, filtrage, recherche et tri stateless sur les lignes bornées de séance.
     *
     * @param  array<string, mixed>  $params
     */
    public function paginateStateless(array $params = [], ?int $perPage = null): LengthAwarePaginator
    {
        $perPage = $perPage ?: $this->paginationLimit;
        $page = max(1, (int) ($params['page'] ?? 1));
        $search = trim((string) ($params['search'] ?? ''));
        $filters = is_array($params['filters'] ?? null) ? $params['filters'] : [];
        $sort = (string) ($params['sort'] ?? 'priority_score');
        $dir = strtolower((string) ($params['dir'] ?? ($sort === 'priority_score' ? 'desc' : 'asc'))) === 'desc' ? 'desc' : 'asc';

        $collection = $this->all($params);

        // Filtres exacts (hors filtres de portée déjà transmis à StatScope)
        $scopeFilterKeys = ['filiere_id', 'groupe_id', 'projet_id'];
        foreach ($filters as $field => $val) {
            if ($val === null || $val === '' || in_array($field, $scopeFilterKeys, true)) {
                continue;
            }
            if ($field === 'urgent_only') {
                $urgentOnly = filter_var($val, FILTER_VALIDATE_BOOLEAN);
                if ($urgentOnly) {
                    $collection = $collection->filter(fn (StatRecord $rec): bool => $rec->isUrgent());
                }
                continue;
            }
            $collection = $collection->filter(function (StatRecord $rec) use ($field, $val): bool {
                $cur = $rec[$field] ?? null;
                if (is_bool($cur)) {
                    $boolFilter = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

                    return $boolFilter !== null ? $cur === $boolFilter : ((string) (int) $cur === (string) $val);
                }
                if (is_array($cur)) {
                    return in_array((string) $val, array_map('strval', $cur), true);
                }

                return strcasecmp((string) $cur, (string) $val) === 0;
            });
        }

        // Recherche globale
        if ($search !== '') {
            $needle = Str::lower($search);
            $searchable = !empty($this->fieldsSearchable) ? $this->fieldsSearchable : $this->statFields;
            $collection = $collection->filter(function (StatRecord $rec) use ($needle, $searchable): bool {
                $data = $rec->toArray();
                $keys = !empty($searchable) ? $searchable : array_keys($data);
                foreach ($keys as $k) {
                    $v = $data[$k] ?? null;
                    if (is_scalar($v) && str_contains(Str::lower((string) $v), $needle)) {
                        return true;
                    }
                }

                return false;
            });
        }

        // Tri stable (préserve l'ordre source si la colonne demandée n'existe pas)
        $hasSortKey = $collection->isNotEmpty() && $collection->contains(fn (StatRecord $r): bool => isset($r[$sort]));
        $sorted = $hasSortKey
            ? ($dir === 'desc'
                ? $collection->sortByDesc(fn (StatRecord $r) => $r[$sort] ?? 0)->values()
                : $collection->sortBy(fn (StatRecord $r) => $r[$sort] ?? 0)->values())
            : $collection->values();

        $total = $sorted->count();
        $slice = $sorted->forPage($page, $perPage)->values();

        return new LengthAwarePaginator($slice, $total, $perPage, $page, [
            'path' => request()->url(),
            'query' => request()->query(),
        ]);
    }

    // -------------------------------------------------------------------------
    // Garde-fous Lecture Seule Stricte (zéro écriture sur projection stat)
    // -------------------------------------------------------------------------

    /**
     * @param  array<string, mixed>|object  $data
     */
    public function create(array|object $data): never
    {
        throw new BlException("Projection statistique en lecture seule (`{$this->modelName}`) : création interdite.");
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int|string|object $idOrItem, array $data): never
    {
        throw new BlException("Projection statistique en lecture seule (`{$this->modelName}`) : modification directe interdite.");
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateOnlyExistanteAttribute(int|string $id, array $data): never
    {
        throw new BlException("Projection statistique en lecture seule (`{$this->modelName}`) : modification partielle interdite.");
    }

    public function destroy(int|string $id): never
    {
        throw new BlException("Projection statistique en lecture seule (`{$this->modelName}`) : suppression interdite.");
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    public function applyInlinePatch(mixed $entity, array $changes, ?string $formRequestClass = null): never
    {
        throw new BlException("Projection statistique en lecture seule (`{$this->modelName}`) : édition inline interdite.");
    }

    // -------------------------------------------------------------------------
    // Compatibilité CrudController & ActiveUI
    // -------------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public function serializeItem(mixed $item): array
    {
        $data = $item instanceof StatRecord ? $item->toArray() : (array) $item;
        $data['toString'] = (string) $item;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<int, array<string, mixed>>
     */
    public function getIndexStats(array $params = []): array
    {
        return [
            [
                'icon' => 'fas fa-chart-line',
                'label' => $this->title ?: ucfirst($this->modelName),
                'code' => 'total',
                'value' => $this->all($params)->count(),
                'filterField' => null,
                'filterValue' => null,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getFieldsFilterable(): array
    {
        if (method_exists($this, 'initFieldsFilterable') && $this->fieldsFilterable === []) {
            $this->initFieldsFilterable();
        }

        return $this->fieldsFilterable;
    }

    /**
     * @return array<int, string>
     */
    public function getFilterableFieldNames(): array
    {
        return array_values(array_unique(array_merge(
            ['filiere_id', 'groupe_id', 'projet_id', 'urgent_only'],
            $this->fieldsSearchable,
            $this->statFields
        )));
    }

    /**
     * @return array<int, int|string>
     */
    public function getAvailableFilterValues(string $field): array
    {
        return $this->all()
            ->pluck($field)
            ->filter(static fn ($v) => $v !== null && $v !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getFieldsEditable(): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    public function getInlineFieldsEditable(): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    public function getImmutableOnEditFields(): array
    {
        return [];
    }

    /**
     * @return array<int, array{type: string, label: string, icon: string}>
     */
    public function getViewTypes(): array
    {
        return [
            ['type' => 'table', 'label' => 'Vue Tableau', 'icon' => 'fas fa-table'],
        ];
    }

    public function getTableRefreshInterval(): ?int
    {
        return $this->tableRefreshInterval;
    }

    /**
     * Version déterministe branchée directement sur `StatVersionResolver` (zéro COUNT(*)).
     *
     * @param  array<string, mixed>  $params
     */
    public function getRefreshVersionHash(array $params = []): ?string
    {
        $scope = $this->resolveStatScope($params);
        $domains = !empty($this->invalidationDomains) ? $this->invalidationDomains : ['taches', 'presences', 'seances', 'live_coding', 'accompagnements'];
        $versionToken = app(StatEngine::class)->versionResolver()->getVersionToken($domains, $scope->groupeIds);

        return sha1($this->statProviderKey . '|' . $scope->fingerprint() . '|' . $versionToken . '|' . json_encode($params));
    }

    public function hasOrdreColumn(): bool
    {
        return false;
    }

    public function etag(mixed $entity): string
    {
        return sha1((string) json_encode($this->serializeItem($entity)));
    }

    /**
     * @return array<string, mixed>
     */
    public function buildFieldMeta(mixed $entity, string $field, ?string $formRequestClass = null): array
    {
        return [
            'field' => $field,
            'type' => 'string',
            'value' => $entity[$field] ?? null,
            'editable' => false,
            'etag' => $this->etag($entity),
        ];
    }

    /**
     * @param  array<int, string>  $fields
     * @return array<string, mixed>
     */
    public function formatDisplayValues(mixed $entity, array $fields): array
    {
        $out = [];
        foreach ($fields as $f) {
            $out[$f] = $entity[$f] ?? null;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function dataCalcul(array $data): array
    {
        return $data;
    }

    /**
     * @return array{defaults: array<string, mixed>, lockedFields: array<int, string>}
     */
    public function resolveOwnedDefaults(): array
    {
        return ['defaults' => [], 'lockedFields' => []];
    }

    /**
     * @return array<int, int>
     */
    protected function extractIntIds(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        $values = is_array($raw) ? $raw : explode(',', (string) $raw);

        return array_values(array_unique(array_filter(array_map(
            static fn ($v): int => (int) $v,
            $values
        ), static fn (int $id): bool => $id > 0)));
    }
}
