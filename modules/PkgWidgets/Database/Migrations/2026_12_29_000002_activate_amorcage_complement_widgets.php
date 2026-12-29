<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Widgets\WidgetRegistry;

return new class extends Migration
{
    /**
     * Synchronise et active les widgets de recherche (`IND-100`..`IND-108`, `IND-100B`, `IND-100C`)
     * exclusivement pour le rôle `chercheur` (sans le rôle `admin`).
     */
    public function up(): void
    {
        if (!Schema::hasTable('widgets') || !Schema::hasTable('role_widget') || !Schema::hasTable('roles')) {
            return;
        }

        $chercheurRole = Role::firstOrCreate(
            ['name' => Role::CHERCHEUR_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::CHERCHEUR_ROLE]
        );

        WidgetRegistry::flush();
        app(WidgetService::class)->syncFromRegistry();

        $registryWidgets = WidgetRegistry::all();

        Widget::query()
            ->where('section', WidgetSectionEnum::RECHERCHE->value)
            ->get()
            ->each(static function (Widget $widget) use ($chercheurRole, $registryWidgets): void {
                $ref = (string) $widget->reference;
                if (in_array($ref, [
                    'AmorcageRechercheWidget',
                    'AmorcageDistributionChartWidget',
                    'AmorcageBenchmarkCohortesWidget',
                ], true) && isset($registryWidgets[$ref])) {
                    $def = $registryWidgets[$ref];
                    $widget->forceFill([
                        'name' => $def->defaultName(),
                        'label' => $def->defaultLabel(),
                        'definition_metier' => $def->defaultDefinitionMetier(),
                        'formule_label' => $def->defaultFormuleLabel(),
                    ])->save();
                }

                if (in_array($ref, [
                    'AmorcageDistributionChartWidget',
                    'AmorcageBenchmarkCohortesWidget',
                ], true) && !(bool) $widget->is_active) {
                    $widget->forceFill(['is_active' => true])->save();
                }

                $widget->roles()->sync([$chercheurRole->id]);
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
