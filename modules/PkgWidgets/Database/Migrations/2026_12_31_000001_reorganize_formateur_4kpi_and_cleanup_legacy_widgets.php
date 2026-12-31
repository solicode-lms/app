<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Widgets redondants ou orphelins supprimés du catalogue `widgets`.
     *
     * @var array<int, string>
     */
    private const LEGACY_WIDGET_REFERENCES = [
        'ApprenantsEnBlocageWidget',
        'TachesAFaireApprenantsWidget',
        'ApprenantsAucuneProgressionSemaineWidget',
        'ProjetsActifsFormateurWidget',
        'TachesEnCoursApprenantsWidget',
        'ApprenantsSansTacheAFaireWidget',
        'TachesEnCoursAFaireWidget',
        'TachesEnValidationEnCoursWidget',
        'NotificationsUaNonAligneeWidget',
        'EncadrementTacheKpiWidget',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        // 1. Suppression propre des 10 widgets obsolètes/doublons
        $legacyIds = DB::table('widgets')
            ->whereIn('reference', self::LEGACY_WIDGET_REFERENCES)
            ->pluck('id')
            ->all();

        if (!empty($legacyIds)) {
            if (Schema::hasTable('role_widget')) {
                DB::table('role_widget')->whereIn('widget_id', $legacyIds)->delete();
            }
            if (Schema::hasTable('widget_utilisateurs')) {
                DB::table('widget_utilisateurs')->whereIn('widget_id', $legacyIds)->delete();
            }
            if (Schema::hasTable('groupe_dashboard_widgets')) {
                DB::table('groupe_dashboard_widgets')->whereIn('widget_id', $legacyIds)->delete();
            }
            DB::table('widgets')->whereIn('id', $legacyIds)->delete();
        }

        $rolesByName = Schema::hasTable('roles')
            ? DB::table('roles')->pluck('id', 'name')->all()
            : [];
        $colorsByRef = Schema::hasTable('sys_colors')
            ? DB::table('sys_colors')->pluck('id', 'reference')->all()
            : [];

        // 2. Restriction exclusive de SeancesNonFermeesWidget au rôle Surveillant Général
        $seancesWidgetId = DB::table('widgets')
            ->where('reference', 'SeancesNonFermeesWidget')
            ->value('id');
        if ($seancesWidgetId && Schema::hasTable('role_widget')) {
            DB::table('role_widget')->where('widget_id', $seancesWidgetId)->delete();
            if (!empty($rolesByName['surveillant-general'])) {
                DB::table('role_widget')->insert([
                    'role_id' => $rolesByName['surveillant-general'],
                    'widget_id' => $seancesWidgetId,
                ]);
            }
            DB::table('widgets')->where('id', $seancesWidgetId)->update([
                'is_active' => true,
                'is_default_visible' => true,
                'updated_at' => now(),
            ]);
        }

        // 3. Création / activation des 4 KPI Formateur aux ordres 1..4
        $formateurKpis = [
            [
                'reference' => 'EngagementKpiWidget',
                'name' => 'Engagement',
                'label' => 'Apprenants en travail, absents et hors cadre',
                'definition_metier' => 'Synthétise le nombre d’apprenants actifs en travail, les absents du jour et les apprenants hors cadre (sans tâche >= 30 min de séance ou multi-tâches).',
                'formule_label' => 'StatEngine::resolve(stats.engagement.seance)',
                'icon' => 'fas fa-users',
                'ordre' => 1,
                'color_ref' => 'info',
            ],
            [
                'reference' => 'EncadrementKpiWidget',
                'name' => 'Encadrement',
                'label' => 'Tuto en cours, Live Coding N1/N2 & Présentations',
                'definition_metier' => 'Affiche le tutoriel en cours (#ordre · slug), l’état du Live Coding N1 collectif, les apprenants en attente de Live Coding N2 et de Présentation.',
                'formule_label' => 'StatEngine::resolve(stats.encadrement.tuto)',
                'icon' => 'fas fa-chalkboard-teacher',
                'ordre' => 2,
                'color_ref' => 'indigo',
            ],
            [
                'reference' => 'ValidationKpiWidget',
                'name' => 'Validation',
                'label' => 'Tâches en attente de validation',
                'definition_metier' => 'Compte les réalisations de tâches en attente de validation (TO_APPROVE et EN_EVALUATION) avec ventilation P1/P2 et alertes > 48h de séance.',
                'formule_label' => 'StatEngine::resolve(stats.validation.file)',
                'icon' => 'fas fa-clipboard-check',
                'ordre' => 3,
                'color_ref' => 'warning',
            ],
            [
                'reference' => 'BlocagePedagogiqueKpiWidget',
                'name' => 'Blocage pédagogique',
                'label' => 'Apprenants en besoin d’aide / accompagnement',
                'definition_metier' => 'Compte les apprenants ayant une demande Besoin d’aide (BESOIN_AIDE) ou un suivi d’accompagnement ouvert non traité.',
                'formule_label' => 'StatEngine::resolve(stats.blocage.ouverts)',
                'icon' => 'fas fa-hands-helping',
                'ordre' => 4,
                'color_ref' => 'danger',
            ],
        ];

        $now = now();
        foreach ($formateurKpis as $kpi) {
            $existingId = DB::table('widgets')->where('reference', $kpi['reference'])->value('id');
            $data = [
                'name' => $kpi['name'],
                'label' => $kpi['label'],
                'definition_metier' => $kpi['definition_metier'],
                'formule_label' => $kpi['formule_label'],
                'icon' => $kpi['icon'],
                'ordre' => $kpi['ordre'],
                'type' => 'card',
                'section' => 'kpi',
                'is_active' => true,
                'is_default_visible' => true,
                'sys_color_id' => $colorsByRef[$kpi['color_ref']] ?? null,
                'updated_at' => $now,
            ];

            if ($existingId) {
                DB::table('widgets')->where('id', $existingId)->update($data);
                $widgetId = (int) $existingId;
            } else {
                $widgetId = (int) DB::table('widgets')->insertGetId(array_merge($data, [
                    'reference' => $kpi['reference'],
                    'created_at' => $now,
                ]));
            }

            if (Schema::hasTable('role_widget') && !empty($rolesByName['formateur'])) {
                $existsPivot = DB::table('role_widget')
                    ->where('role_id', $rolesByName['formateur'])
                    ->where('widget_id', $widgetId)
                    ->exists();
                if (!$existsPivot) {
                    DB::table('role_widget')->insert([
                        'role_id' => $rolesByName['formateur'],
                        'widget_id' => $widgetId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        $kpiRefs = [
            'EngagementKpiWidget',
            'EncadrementKpiWidget',
            'ValidationKpiWidget',
            'BlocagePedagogiqueKpiWidget',
        ];
        $ids = DB::table('widgets')->whereIn('reference', $kpiRefs)->pluck('id')->all();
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
