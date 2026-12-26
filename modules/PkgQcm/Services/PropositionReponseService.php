<?php

namespace Modules\PkgQcm\Services;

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
}
