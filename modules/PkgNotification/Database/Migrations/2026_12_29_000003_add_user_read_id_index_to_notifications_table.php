<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('notifications')) {
            return;
        }

        if (!Schema::hasIndex('notifications', 'notifications_user_read_id_idx')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->index(['user_id', 'is_read', 'id'], 'notifications_user_read_id_idx');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('notifications')) {
            return;
        }

        if (Schema::hasIndex('notifications', 'notifications_user_read_id_idx')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropIndex('notifications_user_read_id_idx');
            });
        }
    }
};
