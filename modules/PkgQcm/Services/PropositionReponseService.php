<?php

namespace Modules\PkgQcm\Services;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgQcm\Models\PropositionReponse;
use Modules\PkgQcm\Services\Base\BasePropositionReponseService;

/**
 * Service métier PropositionReponse — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class PropositionReponseService extends BasePropositionReponseService
{
    /**
     * Calcule automatiquement l'ordre de la proposition au sein de sa question.
     *
     * @param array<string, mixed> $data
     */
    protected function beforeCreateRules(array &$data): void
    {
        if (empty($data['ordre']) && !empty($data['question_id'])) {
            $data['ordre'] = (int) PropositionReponse::where('question_id', $data['question_id'])->max('ordre') + 1;
        }
    }

    /**
     * Interdit la suppression d'une proposition déjà sélectionnée dans des réponses d'apprenants.
     *
     * @param mixed $entity
     * @throws BlException
     */
    protected function beforeDeleteRules($entity, ?int $id = null): void
    {
        if (!$entity) {
            return;
        }

        if ($entity->reponseQcms()->exists()) {
            throw new BlException(
                __('Impossible de supprimer cette proposition car elle est déjà liée à des réponses d\'apprenants.')
            );
        }
    }
}
