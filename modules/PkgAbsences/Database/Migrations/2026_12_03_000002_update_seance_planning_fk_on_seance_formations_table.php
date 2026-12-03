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
            $table->dropForeign(['seance_planning_id']);
            $table->foreign('seance_planning_id')
                ->references('id')
                ->on('seance_plannings')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seance_formations', function (Blueprint $table) {
            $table->dropForeign(['seance_planning_id']);
            $table->foreign('seance_planning_id')
                ->references('id')
                ->on('seance_plannings')
                ->onDelete('cascade');
        });
    }
};
