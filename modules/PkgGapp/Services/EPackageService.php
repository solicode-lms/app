<?php

namespace Modules\PkgGapp\Services;

use Illuminate\Database\Eloquent\Model;
use Modules\PkgGapp\Services\Base\BaseEPackageService;

/**
 * Service métier EPackage — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class EPackageService extends BaseEPackageService
{
    /**
     * Enrichit la sérialisation avec le résumé Gapp du package.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);

        return array_merge(
            $data,
            app(CrudCustomizationAnalyzerService::class)->inspectPackage($item)
        );
    }
}
