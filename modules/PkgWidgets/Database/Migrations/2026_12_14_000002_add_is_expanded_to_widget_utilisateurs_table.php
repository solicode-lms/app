<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('widget_utilisateurs') || Schema::hasColumn('widget_utilisateurs', 'is_expanded')) {
            return;
        }

        Schema::table('widget_utilisateurs', function (Blueprint $table) {
            $table->boolean('is_expanded')->default(false)->after('visible');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('widget_utilisateurs') || !Schema::hasColumn('widget_utilisateurs', 'is_expanded')) {
            return;
        }

        Schema::table('widget_utilisateurs', function (Blueprint $table) {
            $table->dropColumn('is_expanded');
        });
    }
};
