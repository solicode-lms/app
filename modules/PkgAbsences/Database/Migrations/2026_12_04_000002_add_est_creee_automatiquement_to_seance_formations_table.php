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
        Schema::table('seance_formations', function (Blueprint $table) {
            if (!Schema::hasColumn('seance_formations', 'est_creee_automatiquement')) {
                $table->boolean('est_creee_automatiquement')
                    ->default(false)
                    ->after('forcer_confirmation_apprenant');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seance_formations', function (Blueprint $table) {
            if (Schema::hasColumn('seance_formations', 'est_creee_automatiquement')) {
                $table->dropColumn('est_creee_automatiquement');
            }
        });
    }
};
