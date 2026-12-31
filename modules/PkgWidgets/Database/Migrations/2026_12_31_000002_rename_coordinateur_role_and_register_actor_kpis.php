<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('roles')) {
            return;
        }

        // 1. Renommage atomique `admin-formateur` -> `coordinateur-pedagogique`
        $oldRole = DB::table('roles')->where('name', 'admin-formateur')->first();
        $newRole = DB::table('roles')->where('name', 'coordinateur-pedagogique')->first();

        if ($oldRole && !$newRole) {
            DB::table('roles')->where('id', $oldRole->id)->update([
                'name' => 'coordinateur-pedagogique',
                'reference' => 'coordinateur-pedagogique',
                'updated_at' => now(),
            ]);
            $coordRoleId = (int) $oldRole->id;
        } elseif ($oldRole && $newRole) {
            $coordRoleId = (int) $newRole->id;
            $oldId = (int) $oldRole->id;

            // Fusion sécurisée des pivots sans doublons
            if (Schema::hasTable('model_has_roles')) {
                $oldAssignments = DB::table('model_has_roles')->where('role_id', $oldId)->get();
                foreach ($oldAssignments as $row) {
                    $exists = DB::table('model_has_roles')
                        ->where('role_id', $coordRoleId)
                        ->where('model_type', $row->model_type)
                        ->where('model_id', $row->model_id)
                        ->exists();
                    if (!$exists) {
                        DB::table('model_has_roles')->insert([
                            'role_id' => $coordRoleId,
                            'model_type' => $row->model_type,
                            'model_id' => $row->model_id,
                        ]);
                    }
                }
                DB::table('model_has_roles')->where('role_id', $oldId)->delete();
            }

            if (Schema::hasTable('role_has_permissions')) {
                $oldPerms = DB::table('role_has_permissions')->where('role_id', $oldId)->pluck('permission_id')->all();
                foreach ($oldPerms as $permId) {
                    $exists = DB::table('role_has_permissions')
                        ->where('role_id', $coordRoleId)
                        ->where('permission_id', $permId)
                        ->exists();
                    if (!$exists) {
                        DB::table('role_has_permissions')->insert([
                            'role_id' => $coordRoleId,
                            'permission_id' => $permId,
                        ]);
                    }
                }
                DB::table('role_has_permissions')->where('role_id', $oldId)->delete();
            }

            if (Schema::hasTable('menu_items')) {
                DB::table('menu_items')->where('role_id', $oldId)->update(['role_id' => $coordRoleId]);
            }
            if (Schema::hasTable('role_widget')) {
                DB::table('role_widget')->where('role_id', $oldId)->delete();
            }
            DB::table('roles')->where('id', $oldId)->delete();
        } else {
            $coordRoleId = $newRole ? (int) $newRole->id : (int) DB::table('roles')->insertGetId([
                'name' => 'coordinateur-pedagogique',
                'guard_name' => 'web',
                'reference' => 'coordinateur-pedagogique',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Mettre à jour les JSON `workflow_validation_sessions.roles_autorises`
        if (Schema::hasTable('workflow_validation_sessions') && Schema::hasColumn('workflow_validation_sessions', 'roles_autorises')) {
            $wfRows = DB::table('workflow_validation_sessions')->get(['id', 'roles_autorises']);
            foreach ($wfRows as $wf) {
                $raw = (string) ($wf->roles_autorises ?? '');
                if (str_contains($raw, 'admin-formateur')) {
                    DB::table('workflow_validation_sessions')->where('id', $wf->id)->update([
                        'roles_autorises' => str_replace('admin-formateur', 'coordinateur-pedagogique', $raw),
                    ]);
                }
            }
        }

        if (class_exists(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        if (!Schema::hasTable('widgets')) {
            return;
        }

        $rolesByName = DB::table('roles')->pluck('id', 'name')->all();
        $colorsByRef = Schema::hasTable('sys_colors') ? DB::table('sys_colors')->pluck('id', 'reference')->all() : [];
        $now = now();

        // 2. Création / activation des 12 KPI Jalon 2 + RemarquesReferentielWidget
        $definitions = [
            // Coordinateur Pédagogique (4 KPI + RemarquesReferentielWidget)
            ['ref' => 'CoordSessionsValidationKpiWidget', 'name' => 'Validation des Sessions (V1)', 'label' => 'Sessions prêtes vs en attente de validation', 'icon' => 'fas fa-route', 'ordre' => 1, 'type' => 'card', 'section' => 'kpi', 'color' => 'indigo'],
            ['ref' => 'CoordTutosValidationKpiWidget', 'name' => 'Validation des Tutos (V2 / V3)', 'label' => 'Tutoriels restant à relire (V2) et réaliser (V3)', 'icon' => 'fas fa-check-double', 'ordre' => 2, 'type' => 'card', 'section' => 'kpi', 'color' => 'info'],
            ['ref' => 'CoordRemarquesDiscussionsKpiWidget', 'name' => 'Remarques & Discussions', 'label' => 'Remarques ouvertes sur Sessions, UA et Tutoriels', 'icon' => 'fas fa-comments', 'ordre' => 3, 'type' => 'card', 'section' => 'kpi', 'color' => 'warning'],
            ['ref' => 'CoordQualiteUaKpiWidget', 'name' => 'Qualité Référentiel UA', 'label' => 'UA non alignées et couverture du référentiel', 'icon' => 'fas fa-puzzle-piece', 'ordre' => 4, 'type' => 'card', 'section' => 'kpi', 'color' => 'orange'],
            ['ref' => 'RemarquesReferentielWidget', 'name' => 'Remarques & Discussions Référentiel', 'label' => 'Remarques ouvertes à répondre sur Sessions, UA et Tutoriels', 'icon' => 'fas fa-comments', 'ordre' => 5, 'type' => 'table', 'section' => 'planning', 'color' => 'warning'],

            // Apprenant (4 KPI)
            ['ref' => 'ApprenantEngagementKpiWidget', 'name' => 'Mon Engagement', 'label' => 'Présence du jour et tâches en cours', 'icon' => 'fas fa-user-check', 'ordre' => 1, 'type' => 'card', 'section' => 'kpi', 'color' => 'info'],
            ['ref' => 'ApprenantLiveCodingKpiWidget', 'name' => 'Live Coding & Présentation', 'label' => 'Mon statut Live Coding N1/N2 et Présentations', 'icon' => 'fas fa-laptop-code', 'ordre' => 2, 'type' => 'card', 'section' => 'kpi', 'color' => 'indigo'],
            ['ref' => 'ApprenantProgressionKpiWidget', 'name' => 'Mon Projet & Tâches', 'label' => 'Avancement du projet actif et tâches restantes', 'icon' => 'fas fa-tasks', 'ordre' => 3, 'type' => 'card', 'section' => 'kpi', 'color' => 'success'],
            ['ref' => 'ApprenantAideValidationKpiWidget', 'name' => 'Aide & Compétences', 'label' => "Demandes d'aide, révisions et compétences", 'icon' => 'fas fa-graduation-cap', 'ordre' => 4, 'type' => 'card', 'section' => 'kpi', 'color' => 'warning'],

            // Surveillant Général (4 KPI Assiduité)
            ['ref' => 'SurveillantAbsentsKpiWidget', 'name' => 'Absents du jour', 'label' => 'Absents confirmés sur les séances du jour', 'icon' => 'fas fa-user-times', 'ordre' => 1, 'type' => 'card', 'section' => 'kpi', 'color' => 'danger'],
            ['ref' => 'SurveillantNonValidesKpiWidget', 'name' => 'À vérifier / Non validés', 'label' => 'Confirmations apprenants à vérifier et en attente', 'icon' => 'fas fa-user-clock', 'ordre' => 2, 'type' => 'card', 'section' => 'kpi', 'color' => 'warning'],
            ['ref' => 'SurveillantSeancesKpiWidget', 'name' => 'Séances non clôturées', 'label' => 'Séances ouvertes et retards > 24h', 'icon' => 'fas fa-door-open', 'ordre' => 3, 'type' => 'card', 'section' => 'kpi', 'color' => 'orange'],
            ['ref' => 'SurveillantTauxAssiduiteKpiWidget', 'name' => "Taux d'assiduité", 'label' => "Pourcentage d'assiduité et créneau actif", 'icon' => 'fas fa-percentage', 'ordre' => 4, 'type' => 'card', 'section' => 'kpi', 'color' => 'success'],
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

        // Activer UaNonAligneeWidget pour le Coordinateur Pédagogique
        DB::table('widgets')->where('reference', 'UaNonAligneeWidget')->update([
            'is_active' => true,
            'is_default_visible' => true,
            'updated_at' => $now,
        ]);

        // 3. Synchronisation exacte de `role_widget` par rôle (4 KPI + widgets sans doublon)
        if (!Schema::hasTable('role_widget')) {
            return;
        }

        $widgetsByRef = DB::table('widgets')->pluck('id', 'reference')->all();
        $roleMatrix = [
            'formateur' => [
                'EngagementKpiWidget',
                'EncadrementKpiWidget',
                'ValidationKpiWidget',
                'BlocagePedagogiqueKpiWidget',
                'ActiviteGroupeSeanceWidget',
                'AbsentsJourWidget',
                'EncadrementTacheEnCoursWidget',
                'LiveCodingTutorielWidget',
                'TachesAEvaluerWidget',
                'RemediationBlocageWidget',
                'GroupesSuiviSessionsWidget',
            ],
            'apprenant' => [
                'ApprenantEngagementKpiWidget',
                'ApprenantLiveCodingKpiWidget',
                'ApprenantProgressionKpiWidget',
                'ApprenantAideValidationKpiWidget',
                'TachesEnCoursWidget',
                'RemediationBlocageWidget',
                'LiveCodingTutorielWidget',
                'AbsentsJourWidget',
            ],
            'coordinateur-pedagogique' => [
                'CoordSessionsValidationKpiWidget',
                'CoordTutosValidationKpiWidget',
                'CoordRemarquesDiscussionsKpiWidget',
                'CoordQualiteUaKpiWidget',
                'GroupesSuiviSessionsWidget',
                'RemarquesReferentielWidget',
                'UaNonAligneeWidget',
            ],
            'surveillant-general' => [
                'SurveillantAbsentsKpiWidget',
                'SurveillantNonValidesKpiWidget',
                'SurveillantSeancesKpiWidget',
                'SurveillantTauxAssiduiteKpiWidget',
                'AbsentsJourWidget',
                'SeancesNonFermeesWidget',
            ],
        ];

        foreach ($roleMatrix as $roleName => $refs) {
            $roleId = $rolesByName[$roleName] ?? null;
            if (!$roleId) {
                continue;
            }
            DB::table('role_widget')->where('role_id', $roleId)->delete();
            foreach ($refs as $ref) {
                if (!empty($widgetsByRef[$ref])) {
                    DB::table('role_widget')->insert([
                        'role_id' => $roleId,
                        'widget_id' => $widgetsByRef[$ref],
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('roles')) {
            DB::table('roles')->where('name', 'coordinateur-pedagogique')->update([
                'name' => 'admin-formateur',
                'reference' => 'admin-formateur',
            ]);
        }
    }
};
