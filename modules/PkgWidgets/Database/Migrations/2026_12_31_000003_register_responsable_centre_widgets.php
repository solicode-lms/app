<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('widgets') || !Schema::hasTable('roles')) {
            return;
        }

        $rolesByName = DB::table('roles')->pluck('id', 'name')->all();
        $colorsByRef = Schema::hasTable('sys_colors') ? DB::table('sys_colors')->pluck('id', 'reference')->all() : [];
        $now = now();

        $definitions = [
            ['ref' => 'RespCouvertureUaKpiWidget', 'name' => 'Couverture & Réalisation UA', 'label' => 'Taux d’affectation et de réalisation des UA existantes du centre', 'icon' => 'fas fa-layer-group', 'ordre' => 1, 'type' => 'card', 'section' => 'kpi', 'color' => 'indigo'],
            ['ref' => 'RespActiviteCentreKpiWidget', 'name' => 'Santé & Activité du Centre', 'label' => 'Taux d’apprenants actifs en tâche et alertes sans tâche >= 30 min', 'icon' => 'fas fa-heartbeat', 'ordre' => 2, 'type' => 'card', 'section' => 'kpi', 'color' => 'info'],
            ['ref' => 'RespAuditHorsIaKpiWidget', 'name' => 'Audit Externe & Formateurs', 'label' => 'Attente LC N2, taux de rattrapage et validations formateurs', 'icon' => 'fas fa-shield-alt', 'ordre' => 3, 'type' => 'card', 'section' => 'kpi', 'color' => 'warning'],
            ['ref' => 'RespPvEfmCompletudeKpiWidget', 'name' => "Complétude PV d'EFM", 'label' => 'Modules prêts pour export officiel vs incomplets', 'icon' => 'fas fa-file-signature', 'ordre' => 4, 'type' => 'card', 'section' => 'kpi', 'color' => 'success'],
            ['ref' => 'RespCouvertureUaWidget', 'name' => 'Couverture & Réalisation UA (Centre)', 'label' => 'Comparatif par module des UA affectées et réalisées', 'icon' => 'fas fa-layer-group', 'ordre' => 5, 'type' => 'table', 'section' => 'progression', 'color' => 'indigo'],
            ['ref' => 'RespAuditHorsIaWidget', 'name' => 'Audit Externe Hors IA & Formateurs', 'label' => 'Synthèse par groupe : validations, rattrapages et délais hors IA', 'icon' => 'fas fa-shield-alt', 'ordre' => 7, 'type' => 'table', 'section' => 'progression', 'color' => 'warning'],
            ['ref' => 'RespPvEfmControleWidget', 'name' => "Contrôle Complétude PV d'EFM", 'label' => 'Statut Complet / Incomplet par Module et Groupe avant export', 'icon' => 'fas fa-file-signature', 'ordre' => 8, 'type' => 'table', 'section' => 'progression', 'color' => 'success'],
        ];

        foreach ($definitions as $def) {
            $existingId = DB::table('widgets')->where('reference', $def['ref'])->value('id');
            $data = [
                'name' => $def['name'],
                'label' => $def['label'],
                'icon' => $def['icon'],
                'ordre' => $def['ordre'],
                'type' => $def['type'],
                'section' => $def['section'],
                'is_active' => true,
                'is_default_visible' => true,
                'sys_color_id' => $colorsByRef[$def['color']] ?? null,
                'updated_at' => $now,
            ];
            if ($existingId) {
                DB::table('widgets')->where('id', $existingId)->update($data);
            } else {
                DB::table('widgets')->insert(array_merge($data, [
                    'reference' => $def['ref'],
                    'created_at' => $now,
                ]));
            }
        }

        if (!Schema::hasTable('role_widget')) {
            return;
        }

        $respRoleId = $rolesByName['responsable-formation'] ?? null;
        if (!$respRoleId) {
            return;
        }

        $widgetsByRef = DB::table('widgets')->pluck('id', 'reference')->all();
        $respRefs = [
            'RespCouvertureUaKpiWidget',
            'RespActiviteCentreKpiWidget',
            'RespAuditHorsIaKpiWidget',
            'RespPvEfmCompletudeKpiWidget',
            'RespCouvertureUaWidget',
            'ActiviteGroupeSeanceWidget',
            'RespAuditHorsIaWidget',
            'RespPvEfmControleWidget',
        ];

        DB::table('role_widget')->where('role_id', $respRoleId)->delete();
        foreach ($respRefs as $ref) {
            if (!empty($widgetsByRef[$ref])) {
                DB::table('role_widget')->insert([
                    'role_id' => $respRoleId,
                    'widget_id' => $widgetsByRef[$ref],
                ]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        $refs = [
            'RespCouvertureUaKpiWidget',
            'RespActiviteCentreKpiWidget',
            'RespAuditHorsIaKpiWidget',
            'RespPvEfmCompletudeKpiWidget',
            'RespCouvertureUaWidget',
            'RespAuditHorsIaWidget',
            'RespPvEfmControleWidget',
        ];
        $ids = DB::table('widgets')->whereIn('reference', $refs)->pluck('id')->all();
        if (!empty($ids)) {
            if (Schema::hasTable('role_widget')) {
                DB::table('role_widget')->whereIn('widget_id', $ids)->delete();
            }
            if (Schema::hasTable('widget_utilisateurs')) {
                DB::table('widget_utilisateurs')->whereIn('widget_id', $ids)->delete();
            }
            DB::table('widgets')->whereIn('id', $ids)->delete();
        }
    }
};
