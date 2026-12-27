<?php

namespace Modules\Core\Services\Traits;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Trait StatelessQueryTrait
 *
 * Fournit une pagination et un filtrage stateless (sans ViewStateService)
 * pour les services consommés par une interface réactive JSON (gapp-ui / Alpine.js),
 * tout en réutilisant les mécanismes existants de BaseService (withScope,
 * getFieldsSearchable, filter, applySort, index_with_relations).
 */
trait StatelessQueryTrait
{
    /**
     * Paginer les enregistrements à partir de paramètres explicites de requête
     * sans lire ni modifier ViewStateService.
     *
     * @param array $params    Paramètres stateless ('search', 'sort', 'dir', 'filters').
     * @param int   $perPage   Nombre d'éléments par page (borné entre 1 et 100).
     * @param array $withCount Relations à compter via withCount().
     * @param array $columns   Colonnes à sélectionner.
     * @return LengthAwarePaginator
     */
    public function paginateStateless(
        array $params = [],
        int $perPage = 0,
        array $withCount = [],
        array $columns = ['*']
    ): LengthAwarePaginator {
        $maxLimit = property_exists($this, 'maxPaginationLimit')
            ? max(1, (int) $this->maxPaginationLimit)
            : 100;
        $perPage = $perPage > 0 ? min($perPage, $maxLimit) : $this->paginationLimit;

        return $this->model::withScope(function () use ($params, $perPage, $withCount, $columns) {
            $query = $this->model->newQuery();
            if (method_exists($this, 'applyOwnershipScope')) {
                $this->applyOwnershipScope($query);
            }
            if (method_exists($this, 'applySystemContextScope')) {
                $this->applySystemContextScope($query);
            }
            if (method_exists($this, 'scopeIndexQuery')) {
                $this->scopeIndexQuery($query, $params);
            }
            $table = $this->model->getTable();

            // 1) Recherche globale sur les champs déclarés searchables
            $search = trim((string) ($params['search'] ?? ''));
            if ($search !== '') {
                $searchable = $this->getFieldsSearchable();
                if (!empty($searchable)) {
                    $query->where(function ($q) use ($searchable, $table, $search) {
                        foreach ($searchable as $field) {
                            $q->orWhere("{$table}.{$field}", 'LIKE', "%{$search}%");
                        }
                    });
                }
            }

            // 2) Filtres explicites optionnels (réutilise FilterTrait/QueryBuilderTrait sans ViewState)
            if (!empty($params['filters']) && is_array($params['filters'])) {
                $this->filter($query, $this->model, $params['filters']);
            }

            // 3) Tri sécurisé via SortTrait (ou tri par défaut si non spécifié)
            $sortField = $params['sort'] ?? null;
            $sortDir = strtolower((string) ($params['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
            if (!empty($sortField) && is_string($sortField)) {
                $this->applySort($query, [$sortField => $sortDir]);
            } else {
                $this->applySort($query, null);
            }

            // 4) Eager loading et compteurs de relations
            if (!empty($this->index_with_relations)) {
                $query->with(array_unique($this->index_with_relations));
            }
            if (!empty($withCount)) {
                $query->withCount($withCount);
            }

            $paginator = $query->paginate($perPage, $columns);

            if (property_exists($this, 'totalFilteredCount')) {
                $this->totalFilteredCount = $paginator->total();
            }

            return $paginator;
        });
    }
}
