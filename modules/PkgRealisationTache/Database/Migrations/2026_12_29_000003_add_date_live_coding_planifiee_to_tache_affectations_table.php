<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tache_affectations') && !Schema::hasColumn('tache_affectations', 'date_live_coding_planifiee')) {
            Schema::table('tache_affectations', function (Blueprint $table) {
                $table->dateTime('date_live_coding_planifiee')
                    ->nullable()
                    ->after('date_fin_live_coding_collectif');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tache_affectations') && Schema::hasColumn('tache_affectations', 'date_live_coding_planifiee')) {
            Schema::table('tache_affectations', function (Blueprint $table) {
                $table->dropColumn('date_live_coding_planifiee');
            });
        }
    }
};
