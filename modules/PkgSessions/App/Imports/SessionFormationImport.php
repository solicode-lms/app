<?php

namespace Modules\PkgSessions\App\Imports;

use App\Helpers\TextHelper;
use Modules\PkgSessions\App\Imports\Base\BaseSessionFormationImport;
use Modules\PkgSessions\Models\SessionFormation;

class SessionFormationImport extends BaseSessionFormationImport
{
    /**
     * Convertit les champs riches Markdown en HTML avant la création/mise à jour de la session.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?SessionFormation
    {
        $keys = array_keys($row);
        foreach ([7, 10] as $index) {
            if (array_key_exists($index, $keys)) {
                $key = $keys[$index];
                if (is_string($row[$key])) {
                    $row[$key] = TextHelper::markdownToRichHtml($row[$key]);
                }
            }
        }

        return parent::model($row);
    }
}
