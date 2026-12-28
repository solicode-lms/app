<?php

namespace Modules\Core\Services;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Events\EntityLifecycleEvent;
use Modules\Core\Models\YamlRecord;
use Symfony\Component\Yaml\Yaml;

/**
 * Socle abstrait des services CRUD stockés en YAML (`storage_driver: yaml`),
 * 100 % compatible avec `CrudController` et les vues ActiveUI générées par `gapp make:crud`.
 */
abstract class YamlBase3Service
{
    protected string $storageFile = '';
    public string $modelName = 'record';
    public ?string $moduleName = null;
    protected string $labelAttribute = 'id';
    protected int $paginationLimit = 25;
    protected ?int $tableRefreshInterval = null;
    protected string $title = '';

    /** @var array<int, string> */
    protected array $yamlFields = [];

    /** @var array<int, string> */
    protected array $fieldsSearchable = [];

    /** @var array<int, string> */
    protected array $booleanFields = [];

    /** @var array<int, string> */
    protected array $dateTimeFields = [];

    /** @var array<int, string> */
    protected array $readOnlyFields = [];

    /** @var array<int, string> */
    protected array $immutableOnEditFields = [];

    /** @var array<int, string> */
    protected array $inlineEditableFields = [];

    /** @var array<string, string> */
    protected array $inlineFieldTypes = [];

    /** @var array<int, string> */
    protected array $index_with_relations = [];

    /** @var array<int, string> */
    protected array $manyToManyFields = [];

    /** @var array<string, string> */
    protected array $manyToOneMeta = [];

    /** @var array<string, string> */
    protected array $manyToManyMeta = [];

    /** @var array<string, array<int, array{value: string, label: string}>> */
    protected array $inlineFieldOptions = [];

    /** @var array<int, array<string, mixed>> */
    protected array $fieldsFilterable = [];

    protected bool $emitLifecycleEvents = false;

    /** @var array<string, string> */
    protected array $namedHandlers = [];

    public function __construct()
    {
        // Hook d'initialisation pour les sous-classes générées
    }

    /**
     * Chemin absolu du fichier YAML de stockage.
     */
    protected function resolveStoragePath(): string
    {
        $path = trim($this->storageFile);
        if ($path === '') {
            throw new BlException("storageFile non configuré sur " . static::class);
        }
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path)) {
            return $path;
        }
        return base_path($path);
    }

    /**
     * Lit les lignes brutes depuis le fichier YAML (surchargeable pour les dépôts multi-fichiers).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function loadRawItems(): array
    {
        $filePath = $this->resolveStoragePath();
        if (!is_file($filePath)) {
            return [];
        }
        $parsed = Yaml::parseFile($filePath);
        if (!is_array($parsed)) {
            return [];
        }
        $items = isset($parsed['items']) && is_array($parsed['items']) ? $parsed['items'] : $parsed;
        return array_values(array_filter($items, 'is_array'));
    }

    /**
     * Persiste les lignes brutes dans le fichier YAML (surchargeable).
     *
     * @param array<int, array<string, mixed>> $items
     */
    protected function saveRawItems(array $items): void
    {
        $filePath = $this->resolveStoragePath();
        $dir = dirname($filePath);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new BlException("Impossible de créer le dossier {$dir}.");
        }
        $header = "# Données YAML gérées par Gapp (`{$this->modelName}`)";
        $body = Yaml::dump(['items' => array_values($items)], 6, 2, Yaml::DUMP_OBJECT_AS_MAP);
        file_put_contents($filePath, "{$header}\n{$body}");
    }

    /**
     * @param array<string, mixed> $row
     */
    protected function hydrateRecord(array $row): YamlRecord
    {
        return new YamlRecord($row, $this->modelName, $this->labelAttribute);
    }

    /**
     * @return Collection<int, YamlRecord>
     */
    public function all(): Collection
    {
        return collect($this->loadRawItems())->map(fn (array $row) => $this->hydrateRecord($row));
    }

    /**
     * @return Collection<int, YamlRecord>
     */
    public function allForSelect(): Collection
    {
        return $this->all();
    }

    /**
     * @param array<int, int|string> $ids
     * @return Collection<int, YamlRecord>
     */
    public function getByIds(array $ids): Collection
    {
        $set = array_map('strval', $ids);
        return $this->all()->filter(fn (YamlRecord $r) => in_array((string) $r->getKey(), $set, true))->values();
    }

    public function createInstance(array $data = []): YamlRecord
    {
        return $this->hydrateRecord($data);
    }

    public function find(int|string $id): ?YamlRecord
    {
        $needle = (string) $id;
        return $this->all()->first(fn (YamlRecord $r) => (string) $r->getKey() === $needle);
    }

    public function edit(int|string $id): ?YamlRecord
    {
        return $this->find($id);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function paginateStateless(array $params = [], ?int $perPage = null): LengthAwarePaginator
    {
        $perPage = $perPage ?: $this->paginationLimit;
        $page = max(1, (int) ($params['page'] ?? 1));
        $search = trim((string) ($params['search'] ?? ''));
        $filters = is_array($params['filters'] ?? null) ? $params['filters'] : [];
        $sort = (string) ($params['sort'] ?? 'id');
        $dir = strtolower((string) ($params['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        $collection = $this->all();

        // Filtres exacts
        foreach ($filters as $field => $val) {
            if ($val === null || $val === '') {
                continue;
            }
            $collection = $collection->filter(function (YamlRecord $rec) use ($field, $val): bool {
                $cur = $rec[$field] ?? null;
                if (is_bool($cur)) {
                    $boolFilter = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    return $boolFilter !== null ? $cur === $boolFilter : ((string) (int) $cur === (string) $val);
                }
                return strcasecmp((string) $cur, (string) $val) === 0;
            });
        }

        // Recherche globale
        if ($search !== '') {
            $needle = Str::lower($search);
            $searchable = !empty($this->fieldsSearchable) ? $this->fieldsSearchable : $this->yamlFields;
            $collection = $collection->filter(function (YamlRecord $rec) use ($needle, $searchable): bool {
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

        // Tri
        $sorted = $dir === 'desc'
            ? $collection->sortByDesc(fn (YamlRecord $r) => $r[$sort] ?? $r->getKey())->values()
            : $collection->sortBy(fn (YamlRecord $r) => $r[$sort] ?? $r->getKey())->values();

        $total = $sorted->count();
        $slice = $sorted->forPage($page, $perPage)->values();

        return new LengthAwarePaginator($slice, $total, $perPage, $page, [
            'path' => request()->url(),
            'query' => request()->query(),
        ]);
    }

    // -------------------------------------------------------------------------
    // Lifecycle Hooks typés (alignés sur Base3Service)
    // -------------------------------------------------------------------------

    /** @param array<string, mixed> $data */
    protected function beforeCreate(array &$data): void
    {
    }

    /** @param array<string, mixed> $data */
    protected function afterCreate(YamlRecord $entity, array $data): void
    {
    }

    /** @param array<string, mixed> $data */
    protected function beforeUpdate(YamlRecord $entity, array &$data): void
    {
    }

    /** @param array<string, mixed> $data */
    protected function afterUpdate(YamlRecord $entity, array $data): void
    {
    }

    protected function beforeDelete(YamlRecord $entity): void
    {
    }

    protected function afterDelete(YamlRecord $entity): void
    {
    }

    /**
     * @param 'created'|'updated'|'deleted' $action
     * @param array<string, mixed> $payload
     */
    protected function dispatchLifecycleEvent(string $action, YamlRecord $entity, array $payload = []): void
    {
        if (!$this->emitLifecycleEvents) {
            return;
        }
        event(new EntityLifecycleEvent($action, $this->modelName, $this->moduleName, $entity, $payload));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array|object $data): YamlRecord
    {
        $payload = is_object($data) ? (array) $data : $data;
        $this->beforeCreate($payload);

        $items = $this->loadRawItems();

        $maxId = 0;
        foreach ($items as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > $maxId) {
                $maxId = $id;
            }
        }

        $now = now()->toIso8601String();
        $newRow = array_merge([
            'id' => $maxId + 1,
            'reference' => (string) ($payload['reference'] ?? Str::slug((string) ($payload[$this->labelAttribute] ?? Str::random(8)))),
        ], $this->normalizeBooleans($payload), [
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $items[] = $newRow;
        $this->saveRawItems($items);

        $record = $this->hydrateRecord($newRow);
        $this->afterCreate($record, $payload);
        $this->dispatchLifecycleEvent('created', $record, $payload);

        return $record;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int|string|object $idOrItem, array $data): YamlRecord
    {
        $targetId = is_object($idOrItem) && method_exists($idOrItem, 'getKey')
            ? (string) $idOrItem->getKey()
            : (string) $idOrItem;

        $items = $this->loadRawItems();
        $existingRecord = null;
        $targetIdx = null;
        foreach ($items as $idx => $row) {
            if ((string) ($row['id'] ?? '') === $targetId) {
                $existingRecord = $this->hydrateRecord($row);
                $targetIdx = $idx;
                break;
            }
        }

        if ($existingRecord === null || $targetIdx === null) {
            throw new BlException("Enregistrement YAML introuvable (#{$targetId}).");
        }

        $this->beforeUpdate($existingRecord, $data);
        $normalized = $this->normalizeBooleans($data);

        $merged = array_merge($items[$targetIdx], $normalized, [
            'id' => $items[$targetIdx]['id'],
            'updated_at' => now()->toIso8601String(),
        ]);
        $items[$targetIdx] = $merged;

        $this->saveRawItems($items);

        $updatedRecord = $this->hydrateRecord($merged);
        $this->afterUpdate($updatedRecord, $data);
        $this->dispatchLifecycleEvent('updated', $updatedRecord, $data);

        return $updatedRecord;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateOnlyExistanteAttribute(int|string $id, array $data): ?YamlRecord
    {
        $filtered = array_filter($data, static fn ($v) => $v !== null);
        return $this->update($id, $filtered);
    }

    public function destroy(int|string $id): bool
    {
        $targetId = (string) $id;
        $items = $this->loadRawItems();
        $deletedRow = null;
        $kept = [];

        foreach ($items as $row) {
            if ((string) ($row['id'] ?? '') === $targetId) {
                $deletedRow = $row;
            } else {
                $kept[] = $row;
            }
        }

        if ($deletedRow === null) {
            return false;
        }

        $deletedRecord = $this->hydrateRecord($deletedRow);
        $this->beforeDelete($deletedRecord);

        $this->saveRawItems($kept);

        $this->afterDelete($deletedRecord);
        $this->dispatchLifecycleEvent('deleted', $deletedRecord);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeItem(mixed $item): array
    {
        $data = $item instanceof YamlRecord ? $item->toArray() : (array) $item;
        $data['toString'] = (string) $item;
        return $data;
    }

    public function getIndexStats(): array
    {
        return [
            [
                'icon' => 'fas fa-file-code',
                'label' => $this->title ?: ucfirst($this->modelName),
                'code' => 'total',
                'value' => $this->all()->count(),
                'filterField' => null,
                'filterValue' => null,
            ],
        ];
    }

    public function getFieldsFilterable(): array
    {
        if (method_exists($this, 'initFieldsFilterable') && $this->fieldsFilterable === []) {
            $this->initFieldsFilterable();
        }
        return $this->fieldsFilterable;
    }

    /**
     * Retourne la liste légère des champs filtrables sans recalculer `initFieldsFilterable()`.
     *
     * @return array<int, string>
     */
    public function getFilterableFieldNames(): array
    {
        return array_values(array_unique(array_merge($this->fieldsSearchable, $this->yamlFields)));
    }

    /**
     * Retourne les valeurs distinctes non vides d'un champ YAML (compatible `BaseService` / `FilterTrait`).
     *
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
     * Génère une définition de filtre `ManyToOne` compatible avec `CrudController` et `_index.blade.php`
     * sans dépendance Eloquent (`$model` peut être `null` pour une cible `storage_driver: yaml`).
     *
     * @param Collection<int, mixed>|null $data
     * @return array<string, mixed>
     */
    protected function generateManyToOneFilter(
        string $label,
        string $field,
        ?string $model,
        string $displayField,
        $data = null,
        $targetDynamicDropdown = null,
        $targetDynamicDropdownApiUrl = null,
        $targetDynamicDropdownFilter = null
    ): array {
        $collection = $data instanceof Collection ? $data : collect($data ?? []);

        return [
            'label' => $label,
            'field' => $field,
            'type' => 'ManyToOne',
            'options' => $collection
                ->map(static function ($item) use ($displayField): array {
                    $id = is_object($item) && method_exists($item, 'getKey')
                        ? $item->getKey()
                        : (is_array($item) ? ($item['id'] ?? null) : ($item->id ?? null));
                    $labelVal = is_array($item)
                        ? ($item[$displayField] ?? $item['name'] ?? $item['nom'] ?? $id)
                        : ((string) $item !== '' ? (string) $item : ($item[$displayField] ?? $id));

                    return [
                        'id' => $id,
                        'label' => (string) $labelVal,
                    ];
                })
                ->values()
                ->all(),
            'targetDynamicDropdown' => $targetDynamicDropdown,
            'targetDynamicDropdownApiUrl' => $targetDynamicDropdownApiUrl,
            'targetDynamicDropdownFilter' => $targetDynamicDropdownFilter,
        ];
    }

    /**
     * Hook surchargeable pour fournir les options `select` d'un champ éditable inline.
     *
     * @return array<int, array{value: string, label: string}>
     */
    protected function getInlineSelectOptions(string $field, mixed $entity): array
    {
        return $this->inlineFieldOptions[$field] ?? [];
    }

    public function getFieldsEditable(): array
    {
        return array_values(array_diff($this->yamlFields ?: $this->fieldsSearchable, $this->readOnlyFields));
    }

    public function getInlineFieldsEditable(): array
    {
        return $this->inlineEditableFields;
    }

    public function getImmutableOnEditFields(): array
    {
        return $this->immutableOnEditFields;
    }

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

    public function getRefreshVersionHash(array $params = []): ?string
    {
        $file = $this->storageFile !== '' ? $this->resolveStoragePath() : '';
        $mtime = ($file !== '' && is_file($file)) ? (string) filemtime($file) : '0';
        return sha1($mtime . '|' . json_encode($params));
    }

    public function hasOrdreColumn(): bool
    {
        return in_array('ordre', $this->yamlFields, true);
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
        $options = $this->getInlineSelectOptions($field, $entity);
        $type = $options !== []
            ? 'select'
            : ($this->inlineFieldTypes[$field] ?? 'string');

        $meta = [
            'field' => $field,
            'type' => $type,
            'value' => $entity[$field] ?? null,
            'editable' => in_array($field, $this->inlineEditableFields, true),
            'etag' => $this->etag($entity),
        ];

        if ($options !== []) {
            $meta['options'] = $options;
        }

        return $meta;
    }

    /**
     * @param array<string, mixed> $changes
     */
    public function applyInlinePatch(mixed $entity, array $changes, ?string $formRequestClass = null): YamlRecord
    {
        $allowed = array_intersect_key($changes, array_flip($this->inlineEditableFields));
        if ($formRequestClass && class_exists($formRequestClass)) {
            $allRules = (new $formRequestClass())->rules();
            $subsetRules = array_intersect_key($allRules, $allowed);
            if ($subsetRules !== []) {
                Validator::make($allowed, $subsetRules)->validate();
            }
        }
        return $this->update($entity->getKey(), $allowed);
    }

    /**
     * @param array<int, string> $fields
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
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function dataCalcul(array $data): array
    {
        $requestedHandler = isset($data['__handler']) ? trim((string) $data['__handler']) : '';
        if ($requestedHandler !== '' && isset($this->namedHandlers[$requestedHandler])) {
            $method = $this->namedHandlers[$requestedHandler];
            if (method_exists($this, $method)) {
                $record = !empty($data['id']) ? ($this->find($data['id']) ?? $this->createInstance($data)) : $this->createInstance($data);
                $result = $this->{$method}($data, $record, $data);
                if (is_array($result)) {
                    return array_merge($data, $result);
                }
            }
        }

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
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function normalizeBooleans(array $payload): array
    {
        foreach ($this->booleanFields as $bf) {
            if (array_key_exists($bf, $payload)) {
                $payload[$bf] = filter_var($payload[$bf], FILTER_VALIDATE_BOOLEAN);
            }
        }
        return $payload;
    }
}
