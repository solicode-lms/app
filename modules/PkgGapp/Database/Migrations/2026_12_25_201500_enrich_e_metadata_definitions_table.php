<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enrichit e_metadata_definitions comme source unique de vérité (SSOT) pour Gapp et Gapp Studio.
     */
    public function up(): void
    {
        Schema::table('e_metadata_definitions', function (Blueprint $table) {
            if (!Schema::hasColumn('e_metadata_definitions', 'title_fr')) {
                $table->string('title_fr')->nullable()->after('name');
            }
            if (!Schema::hasColumn('e_metadata_definitions', 'supported_v3')) {
                $table->boolean('supported_v3')->default(false)->after('scope');
            }
            if (!Schema::hasColumn('e_metadata_definitions', 'ui_tab')) {
                $table->string('ui_tab', 60)->nullable()->after('groupe');
            }
            if (!Schema::hasColumn('e_metadata_definitions', 'ui_subgroup')) {
                $table->string('ui_subgroup', 60)->nullable()->after('ui_tab');
            }
            if (!Schema::hasColumn('e_metadata_definitions', 'aide_saisie')) {
                $table->text('aide_saisie')->nullable()->after('description');
            }
            if (!Schema::hasColumn('e_metadata_definitions', 'example_value')) {
                $table->longText('example_value')->nullable()->after('aide_saisie');
            }
        });
    }

    public function down(): void
    {
        Schema::table('e_metadata_definitions', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['title_fr', 'supported_v3', 'ui_tab', 'ui_subgroup', 'aide_saisie', 'example_value'],
                static fn (string $col): bool => Schema::hasColumn('e_metadata_definitions', $col)
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
