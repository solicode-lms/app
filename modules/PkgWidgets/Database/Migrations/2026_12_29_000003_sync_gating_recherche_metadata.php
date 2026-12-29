<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Widgets\WidgetRegistry;

return new class extends Migration
{
    /**
     * Synchronise les libellés simplifiés de `GatingRechercheWidget` en base de données.
     */
    public function up(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        WidgetRegistry::flush();
        $definition = WidgetRegistry::find('GatingRechercheWidget');
        $widget = Widget::query()->where('reference', 'GatingRechercheWidget')->first();

        if ($definition && $widget) {
            $widget->forceFill([
                'name' => $definition->defaultName(),
                'label' => $definition->defaultLabel(),
                'definition_metier' => $definition->defaultDefinitionMetier(),
                'formule_label' => $definition->defaultFormuleLabel(),
            ])->save();
        }
    }

    /**
     * Aucun rollback destructif sur les libellés d'affichage.
     */
    public function down(): void
    {
    }
};
