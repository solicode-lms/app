<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                if (!Schema::hasColumn('notifications', 'priority')) {
                    $table->string('priority', 20)->default('normal')->after('type');
                }
                if (!Schema::hasColumn('notifications', 'is_sound_alert')) {
                    $table->boolean('is_sound_alert')->default(false)->after('priority');
                }
            });
        }

        if (Schema::hasTable('groupe_dashboard_configs')) {
            Schema::table('groupe_dashboard_configs', function (Blueprint $table) {
                if (!Schema::hasColumn('groupe_dashboard_configs', 'is_notifications_sound_muted')) {
                    $table->boolean('is_notifications_sound_muted')->default(false)->after('projet_actif_id');
                }
                if (!Schema::hasColumn('groupe_dashboard_configs', 'sound_muted_by_user_id')) {
                    $table->foreignId('sound_muted_by_user_id')
                        ->nullable()
                        ->after('is_notifications_sound_muted')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('groupe_dashboard_configs', 'sound_muted_at')) {
                    $table->timestamp('sound_muted_at')->nullable()->after('sound_muted_by_user_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('groupe_dashboard_configs')) {
            Schema::table('groupe_dashboard_configs', function (Blueprint $table) {
                if (Schema::hasColumn('groupe_dashboard_configs', 'sound_muted_by_user_id')) {
                    $table->dropForeign(['sound_muted_by_user_id']);
                    $table->dropColumn('sound_muted_by_user_id');
                }
                if (Schema::hasColumn('groupe_dashboard_configs', 'sound_muted_at')) {
                    $table->dropColumn('sound_muted_at');
                }
                if (Schema::hasColumn('groupe_dashboard_configs', 'is_notifications_sound_muted')) {
                    $table->dropColumn('is_notifications_sound_muted');
                }
            });
        }

        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                if (Schema::hasColumn('notifications', 'is_sound_alert')) {
                    $table->dropColumn('is_sound_alert');
                }
                if (Schema::hasColumn('notifications', 'priority')) {
                    $table->dropColumn('priority');
                }
            });
        }
    }
};
