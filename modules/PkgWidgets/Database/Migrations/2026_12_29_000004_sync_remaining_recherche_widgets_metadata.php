<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Widgets\WidgetRegistry;

return new class extends Migration
{
    /**
     * Synchronise les libellés utilisateur simplifiés des 7 autres widgets de recherche (`IND-102` à `IND-108`).
     */
    public function up(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        $references = [
            'RevisionRechercheWidget',
            'ChargeLogistiqueRechercheWidget',
            'FileAttenteRechercheWidget',
            'InterventionRemediationRechercheWidget',
            'TrvsRechercheWidget',
            'CouvertureCompetencesRechercheWidget',
            'PlanificationUaRechercheWidget',
        ];

        WidgetRegistry::flush();
        $all = WidgetRegistry::all();

        Widget::query()
            ->whereIn('reference', $references)
            ->get()
            ->each(static function (Widget $widget) use ($all): void {
                $def = $all[(string) $widget->reference] ?? null;
                if (!$def) {
                    return;
                }

                $widget->forceFill([
                    'name' => $def->defaultName(),
                    'label' => $def->defaultLabel(),
                    'definition_metier' => $def->defaultDefinitionMetier(),
                    'formule_label' => $def->defaultFormuleLabel(),
                ])->save();
            });
    }

    /**
     * Aucun rollback destructif sur les libellés d'affichage.
     */
    public function down(): void
    {
    }
};
