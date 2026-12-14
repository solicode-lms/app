<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgWidgets\Widgets\SuiviTaches\DebutSeanceTachesActivesWidget;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        $handler = new DebutSeanceTachesActivesWidget();
        $updates = [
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

        DB::table('widgets')
            ->where('reference', 'DebutSeanceTachesActivesWidget')
            ->update([
                'name' => 'Tâches actives (Début de séance)',
                'label' => 'Cohérence des tâches en cours (0 ou >1)',
            ]);
    }
};
