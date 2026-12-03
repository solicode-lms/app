<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('emploi_temps', function (Blueprint $table) {
            if (!Schema::hasColumn('emploi_temps', 'gestion_automatique_absence')) {
                // La valeur par défaut (true) est portée par EmploiTempService et non figée en BDD.
                $table->boolean('gestion_automatique_absence')
                    ->nullable()
                    ->after('est_actif');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('emploi_temps', function (Blueprint $table) {
            if (Schema::hasColumn('emploi_temps', 'gestion_automatique_absence')) {
                $table->dropColumn('gestion_automatique_absence');
            }
        });
    }
};
