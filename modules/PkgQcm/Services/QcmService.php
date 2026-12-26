<?php

namespace Modules\PkgQcm\Services;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgQcm\Services\Base\BaseQcmService;

/**
 * Service métier Qcm — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class QcmService extends BaseQcmService
{
    /**
     * Injecte les valeurs par défaut avant l'ouverture du formulaire de création.
     *
     * @param array<string, mixed> $data
     * @return \Modules\PkgQcm\Models\Qcm
     */
    public function createInstance(array $data = [])
    {
        if (!isset($data['is_publie'])) {
            $data['is_publie'] = true;
        }

        return parent::createInstance($data);
    }

    /**
     * Empêche la publication d'un QCM qui ne contient encore aucune question active.
     *
     * @param array<string, mixed> $data
     * @throws BlException
     */
    protected function beforeUpdateRules(array &$data, ?int $id = null): void
    {
        if (!$id || !array_key_exists('is_publie', $data) || !(bool) $data['is_publie']) {
            return;
        }

        $qcm = $this->find($id);
        if (!$qcm || (bool) $qcm->is_publie) {
            return;
        }

        if (!$qcm->questions()->where('is_actif', true)->exists()) {
            throw new BlException(__('Impossible de publier ce QCM tant qu\'il ne contient aucune question active.'));
        }
    }

    /**
     * Interdit la suppression d'un QCM dès qu'une passation ou une réponse existe.
     *
     * @param mixed $entity
     * @throws BlException
     */
    protected function beforeDeleteRules($entity, ?int $id = null): void
    {
        if (!$entity) {
            return;
        }

        $hasPassations = $entity->realisationQcms()
            ->where(static function ($query): void {
                $query->whereNotNull('date_debut')
                    ->orWhereNotNull('date_soumission')
                    ->orWhereNotNull('note_obtenu')
                    ->orWhereHas('reponseQcms');
            })
            ->exists();

        if ($hasPassations) {
            throw new BlException(__('Impossible de supprimer ce QCM car des apprenants l\'ont déjà démarré ou soumis.'));
        }
    }
}
