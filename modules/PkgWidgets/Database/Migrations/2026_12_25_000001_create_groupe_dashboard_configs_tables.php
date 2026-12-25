<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('groupe_dashboard_configs')) {
            Schema::create('groupe_dashboard_configs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('groupe_id')->unique()->constrained('groupes')->cascadeOnDelete();
                $table->foreignId('projet_actif_id')->nullable()->constrained('projets')->nullOnDelete();
                $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('groupe_dashboard_widgets')) {
            Schema::create('groupe_dashboard_widgets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('groupe_id')->constrained('groupes')->cascadeOnDelete();
                $table->foreignId('widget_id')->constrained('widgets')->cascadeOnDelete();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_obligatoire')->default(false);
                $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['groupe_id', 'widget_id'], 'groupe_dashboard_widgets_groupe_widget_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('groupe_dashboard_widgets');
        Schema::dropIfExists('groupe_dashboard_configs');
    }
};
