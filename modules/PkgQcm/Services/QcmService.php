<?php

namespace Modules\PkgQcm\Services;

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
}
