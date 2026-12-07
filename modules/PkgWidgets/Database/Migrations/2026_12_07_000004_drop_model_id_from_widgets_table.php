<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Supprime le couplage `model_id` (`sys_models`) sur `widgets` (les widgets sont des classes PHP).
     */
    public function up(): void
    {
        if (!Schema::hasTable('widgets') || !Schema::hasColumn('widgets', 'model_id')) {
            return;
        }

        foreach (Schema::getForeignKeys('widgets') as $fk) {
            if (in_array('model_id', $fk['columns'] ?? [], true) && !empty($fk['name'])) {
                Schema::table('widgets', function (Blueprint $blueprint) use ($fk) {
                    $blueprint->dropForeign($fk['name']);
                });
            }
        }

        Schema::table('widgets', function (Blueprint $table) {
            $table->dropColumn('model_id');
        });
    }

    /**
     * Restaure `model_id` (nullable) sur `widgets`.
     */
    public function down(): void
    {
        if (!Schema::hasTable('widgets') || Schema::hasColumn('widgets', 'model_id')) {
            return;
        }

        Schema::table('widgets', function (Blueprint $table) {
            $table->unsignedBigInteger('model_id')->nullable()->after('type');
            if (Schema::hasTable('sys_models')) {
                $table->foreign('model_id')->references('id')->on('sys_models')->nullOnDelete();
            }
        });
    }
};
