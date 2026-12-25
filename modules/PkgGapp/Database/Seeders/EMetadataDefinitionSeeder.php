<?php

namespace Modules\PkgGapp\Database\Seeders;

use Illuminate\Support\Facades\Schema;
use Modules\PkgGapp\Database\Seeders\Base\BaseEMetadataDefinitionSeeder;
use Modules\PkgGapp\Models\EMetadataDefinition;

class EMetadataDefinitionSeeder extends BaseEMetadataDefinitionSeeder
{
    public function run(): void
    {
        parent::run();
        $this->enrichDefinitionsSsot();
    }

    /**
     * Peuple de façon idempotente les colonnes SSOT (title_fr, supported_v3, ui_tab, ui_subgroup,
     * description propre, aide_saisie, example_value) dans e_metadata_definitions.
     */
    public function enrichDefinitionsSsot(): void
    {
        if (!Schema::hasColumn('e_metadata_definitions', 'title_fr')) {
            return;
        }

        $catalogPath = base_path('modules/PkgGapp/Database/data/e_metadata_definitions_enrichment.php');
        if (!file_exists($catalogPath)) {
            return;
        }

        $catalog = require $catalogPath;
        if (!is_array($catalog)) {
            return;
        }

        foreach ($catalog as $reference => $entry) {
            $def = EMetadataDefinition::query()
                ->where('reference', $reference)
                ->orWhere('name', $reference)
                ->first();

            if (!$def) {
                continue;
            }

            $def->title_fr = $entry['title_fr'] ?? $def->title_fr;
            $def->ui_tab = $entry['ui_tab'] ?? $def->ui_tab;
            $def->ui_subgroup = $entry['ui_subgroup'] ?? $def->ui_subgroup;
            $def->supported_v3 = (bool) ($entry['supported_v3'] ?? false);
            $def->description = $entry['description'] ?? $def->description;
            $def->aide_saisie = $entry['aide_saisie'] ?? $def->aide_saisie;
            $def->example_value = $entry['example_value'] ?? $def->example_value;
            $def->save();
        }
    }
}
