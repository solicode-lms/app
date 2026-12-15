<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('widget_utilisateurs', 'parametres')) {
            Schema::table('widget_utilisateurs', function (Blueprint $table) {
                $table->json('parametres')->nullable()->after('is_expanded');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('widget_utilisateurs', 'parametres')) {
            Schema::table('widget_utilisateurs', function (Blueprint $table) {
                $table->dropColumn('parametres');
            });
        }
    }
};
