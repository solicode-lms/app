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
            $table->boolean('forcer_confirmation_apprenant')
                ->default(false)
                ->after('est_cloturee');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seance_formations', function (Blueprint $table) {
            $table->dropColumn('forcer_confirmation_apprenant');
        });
    }
};
