<?php

namespace Modules\Core\Services\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;

trait CrudReadTrait
{
    /**
     * Renvoie tous les éléments correspondants aux critères donnés.
     *
     * @param array $search Critères de recherche.
     * @param int|null $skip Nombre d'éléments à ignorer.
     * @param int|null $limit Nombre maximal d'éléments à récupérer.
     * @param array $columns Colonnes à récupérer.
     * @return Collection
     */
    public function all(array $columns = ['*']): Collection
    {
        // return $this->model->withScope(fn() =>  $this->model::all());
        return $this->model->withScope(fn() => $this->defaultSort($this->model::query())->get());
    }


    /**
     * méthode utilise pour trouver les élément à afficher dans select en cas de edit et create
     */
    public function getAllForSelect($entity): Collection
    {
        return $this->model->withScope(fn() => $this->model::all());
    }

    /**
     * Retourne une collection bornée pour les listes déroulantes (<select>) de indexViewData()
     * afin d'éviter la saturation mémoire sur les tables opérationnelles volumineuses.
     */
    public function allForSelect(int $limit = 1000): Collection
    {
        return $this->model->withScope(function () use ($limit) {
            $query = method_exists($this, 'applyOwnershipScope')
                ? $this->applyOwnershipScope($this->model->newQuery())
                : $this->model->newQuery();

            if (method_exists($this, 'applySystemContextScope')) {
                $this->applySystemContextScope($query);
            }

            return $this->defaultSort($query)
                ->limit($limit)
                ->get();
        });
    }


    public function count(): int
    {
        return $this->model->withScope(fn() => $this->model::query()->count());
    }
    public function getByIds(array $ids, array $columns = ['*']): \Illuminate\Support\Collection
    {
        return $this->model->withScope(function () use ($ids, $columns) {
            return $this->model::whereIn('id', $ids)->get($columns);
        });
    }


    /**
     * Récupère un élément par son identifiant.
     *
     * @param int $id Identifiant de l'élément à récupérer.
     * @param array $columns Colonnes à récupérer.
     * @return mixed
     */
    public function find(int $id, array $columns = ['*'])
    {
        return $this->model->find($id, $columns);
    }
    /**
     * Récupère un élément à partir de sa référence unique.
     *
     * @param string $reference Le champ de référence unique.
     * @param array $columns Colonnes à récupérer.
     * @return Model|null
     */
    public function getByReference(string $reference, array $columns = ['*'])
    {
        return $this->model->where('reference', $reference)->first($columns);
    }

}