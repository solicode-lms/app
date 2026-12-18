<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgWidgets\Widgets\SuiviTaches\ActiviteGroupeSeanceWidget;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        if (DB::table('widgets')->where('reference', 'ActiviteGroupeSeanceWidget')->exists()) {
            return;
        }

        $handler = new ActiviteGroupeSeanceWidget();
        $updates = [
            'reference' => 'ActiviteGroupeSeanceWidget',
            'name' => $handler->defaultName(),
            'label' => $handler->defaultLabel(),
        ];

        if (Schema::hasColumn('widgets', 'definition_metier')) {
            $updates['definition_metier'] = $handler->defaultDefinitionMetier();
        }
        if (Schema::hasColumn('widgets', 'formule_label')) {
            $updates['formule_label'] = $handler->defaultFormuleLabel();
        }

        DB::table('widgets')
            ->where('reference', 'DebutSeanceTachesActivesWidget')
            ->update($updates);
    }

    public function down(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        if (DB::table('widgets')->where('reference', 'DebutSeanceTachesActivesWidget')->exists()) {
            return;
        }

        DB::table('widgets')
            ->where('reference', 'ActiviteGroupeSeanceWidget')
            ->update([
                'reference' => 'DebutSeanceTachesActivesWidget',
                'name' => 'Tâches actives',
                'label' => 'Tâches actives par apprenant',
            ]);
    }
};
