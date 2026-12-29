<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Widgets\WidgetRegistry;

return new class extends Migration
{
    /**
     * Synchronise et active les 2 widgets complémentaires d'amorçage (`CHART` & `TABLE`).
     */
    public function up(): void
    {
        if (!Schema::hasTable('widgets') || !Schema::hasTable('role_widget') || !Schema::hasTable('roles')) {
            return;
        }

        WidgetRegistry::flush();
        app(WidgetService::class)->syncFromRegistry();

        $roleIds = Role::query()
            ->whereIn('name', [Role::CHERCHEUR_ROLE, Role::ADMIN_ROLE, 'root'])
            ->pluck('id')
            ->all();

        Widget::query()
            ->whereIn('reference', [
                'AmorcageDistributionChartWidget',
                'AmorcageBenchmarkCohortesWidget',
            ])
            ->get()
            ->each(static function (Widget $widget) use ($roleIds): void {
                if (!(bool) $widget->is_active) {
                    $widget->forceFill(['is_active' => true])->save();
                }
                if (!empty($roleIds)) {
                    $widget->roles()->syncWithoutDetaching($roleIds);
                }
            });
    }

    /**
     * Désactive les 2 widgets complémentaires en cas de rollback.
     */
    public function down(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        Widget::query()
            ->whereIn('reference', [
                'AmorcageDistributionChartWidget',
                'AmorcageBenchmarkCohortesWidget',
            ])
            ->update(['is_active' => false]);
    }
};
