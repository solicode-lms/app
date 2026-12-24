<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        $widgetIds = DB::table('widgets')
            ->where('reference', 'ApprenantsSansTacheEnCoursWidget')
            ->pluck('id')
            ->all();

        if (empty($widgetIds)) {
            return;
        }

        if (Schema::hasTable('role_widget')) {
            DB::table('role_widget')->whereIn('widget_id', $widgetIds)->delete();
        }
        if (Schema::hasTable('widget_utilisateurs')) {
            DB::table('widget_utilisateurs')->whereIn('widget_id', $widgetIds)->delete();
        }

        DB::table('widgets')->whereIn('id', $widgetIds)->delete();
    }

    public function down(): void
    {
        // Widget supprimé définitivement (`apprenants-sans-tache-en-cours`).
    }
};
