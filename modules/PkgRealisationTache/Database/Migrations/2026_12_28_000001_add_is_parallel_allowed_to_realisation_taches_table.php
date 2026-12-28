<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('realisation_taches')) {
            return;
        }

        if (!Schema::hasColumn('realisation_taches', 'is_parallel_allowed')) {
            Schema::table('realisation_taches', function (Blueprint $table) {
                $table->boolean('is_parallel_allowed')->default(false)->after('is_live_coding');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('realisation_taches') && Schema::hasColumn('realisation_taches', 'is_parallel_allowed')) {
            Schema::table('realisation_taches', function (Blueprint $table) {
                $table->dropColumn('is_parallel_allowed');
            });
        }
    }
};
