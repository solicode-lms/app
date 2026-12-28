<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesAEvaluerWidget;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        $handler = new TachesAEvaluerWidget();
        DB::table('widgets')
            ->where('reference', 'TachesAEvaluerWidget')
            ->update([
                'name' => $handler->defaultName(),
                'label' => $handler->defaultLabel(),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        DB::table('widgets')
            ->where('reference', 'TachesAEvaluerWidget')
            ->update([
                'name' => 'File d’évaluation',
                'label' => 'Tâches en attente d’évaluation',
                'updated_at' => now(),
            ]);
    }
};
