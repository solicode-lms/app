<?php

namespace Tests\Feature\PkgWidgets;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Models\SessionValidation;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgSessions\Database\Seeders\SessionValidationPermissionSeeder;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Services\WidgetUtilisateurService;
use Modules\PkgWidgets\Widgets\Planning\GroupesSuiviSessionsWidget;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class GroupesSuiviSessionsWidgetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_widget_renders_2_columns_for_admin_formateur_and_formateur_and_refresh_hash_changes(): void
    {
        $uid = strtoupper(Str::random(5));

        foreach ([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::APPRENANT_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web'], ['reference' => 'ROLE-' . strtoupper($roleName)]);
        }

        app(SessionValidationPermissionSeeder::class)->run();

        WidgetRegistry::flush();
        app(WidgetService::class)->syncFromRegistry();

        $widgetModel = Widget::where('reference', 'GroupesSuiviSessionsWidget')->firstOrFail();
        $widgetModel->update(['is_active' => true, 'is_default_visible' => true]);
        $widgetModel->roles()->syncWithoutDetaching(
            Role::whereIn('name', [Role::ADMIN_FORMATEUR_ROLE, Role::FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'])->pluck('id')->all()
        );

        $formateurUser = User::create([
            'name' => 'Formateur W ' . $uid,
            'email' => 'fw-' . strtolower($uid) . '@solicode.test',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'reference' => 'U-FW-' . $uid,
        ]);
        $formateurUser->assignRole(Role::FORMATEUR_ROLE);

        $adminFormateurUser = User::create([
            'name' => 'AdminFormateur W ' . $uid,
            'email' => 'afw-' . strtolower($uid) . '@solicode.test',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'reference' => 'U-AFW-' . $uid,
        ]);
        $adminFormateurUser->assignRole(Role::ADMIN_FORMATEUR_ROLE);

        $apprenantUser = User::create([
            'name' => 'Apprenant W ' . $uid,
            'email' => 'apw-' . strtolower($uid) . '@solicode.test',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'reference' => 'U-APW-' . $uid,
        ]);
        $apprenantUser->assignRole(Role::APPRENANT_ROLE);

        $formateur = Formateur::create([
            'matricule' => 'MAT-W-' . $uid,
            'nom' => 'Formateur',
            'prenom' => 'Widget',
            'email' => $formateurUser->email,
            'user_id' => $formateurUser->id,
            'reference' => 'FRM-W-' . $uid,
        ]);

        $activeAnneeId = \Modules\Core\Services\ActiveAnneeFormationService::resolveActiveId();
        $annee = $activeAnneeId ? AnneeFormation::find($activeAnneeId) : null;
        $annee = $annee ?? AnneeFormation::orderByDesc('id')->first() ?? AnneeFormation::create([
            'titre' => '2031-2032-' . $uid,
            'date_debut' => '2031-09-01',
            'date_fin' => '2032-07-01',
            'reference' => 'ANN-WG-' . $uid,
        ]);

        $filiere = Filiere::create([
            'code' => 'FW-' . $uid,
            'nom' => 'Filière Widget ' . $uid,
            'reference' => 'FIL-WG-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GW-' . $uid,
            'nom' => 'Groupe Widget ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-WG-' . $uid,
        ]);
        $formateur->groupes()->attach($groupe->id);

        $session1 = SessionFormation::create([
            'code' => 'SW1-' . $uid,
            'titre' => 'Session Widget 1',
            'ordre' => 1,
            'objectifs_pedagogique' => 'Obj 1',
            'titre_prototype' => 'Proto 1',
            'description_prototype' => 'Desc 1',
            'titre_projet' => 'Projet 1',
            'description_projet' => 'Desc P1',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'SW1-' . $uid,
        ]);

        $session2 = SessionFormation::create([
            'code' => 'SW2-' . $uid,
            'titre' => 'Session Widget 2',
            'ordre' => 2,
            'objectifs_pedagogique' => 'Obj 2',
            'titre_prototype' => 'Proto 2',
            'description_prototype' => 'Desc 2',
            'titre_projet' => 'Projet 2',
            'description_projet' => 'Desc P2',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'SW2-' . $uid,
        ]);

        $projet1 = Projet::create([
            'titre' => 'Projet Actuel ' . $uid,
            'travail_a_faire' => 'Travail',
            'critere_de_travail' => 'Critères',
            'description' => 'Desc',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'session_formation_id' => $session1->id,
            'reference' => 'PRJ-WG1-' . $uid,
        ]);

        $this->actingAs($formateurUser);
        AffectationProjet::create([
            'projet_id' => $projet1->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(2)->format('Y-m-d 09:00:00'),
            'date_fin' => now()->addDays(10)->format('Y-m-d 17:00:00'),
            'reference' => 'AFF-WG1-' . $uid,
        ]);

        $widgetInstance = app(GroupesSuiviSessionsWidget::class);

        // 1. Apprenant interdit
        $this->actingAs($apprenantUser);
        $apprenantResult = $widgetInstance->getData($apprenantUser);
        $this->assertSame(WidgetEtatEnum::ACCES_INTERDIT, $apprenantResult->etat);

        // 2. Formateur voit exactement son groupe en 2 colonnes
        $this->actingAs($formateurUser);
        $formateurResult = $widgetInstance->getData($formateurUser);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $formateurResult->etat);
        $this->assertCount(2, $formateurResult->payload['columns']);
        $this->assertCount(1, $formateurResult->payload['rows']);

        // Rendu HTML complet sans erreur
        $rendered = $widgetInstance->render($widgetModel, null, $formateurUser);
        $this->assertStringContainsString('GW-' . $uid, $rendered['html']);
        $this->assertStringContainsString('SW2-' . $uid, $rendered['html']);
        $this->assertStringContainsString('gapp:open-discussions', $rendered['html']);

        // 3. Admin-Formateur voit le bouton Valider V1 dans le rendu
        $this->actingAs($adminFormateurUser);
        $renderedAdmin = $widgetInstance->render($widgetModel, null, $adminFormateurUser);
        $this->assertStringContainsString('Valider V1', $renderedAdmin['html']);

        // 4. Le hash d'auto-refresh évolue dès qu'une SessionValidation est enregistrée
        $widgetUserService = app(WidgetUtilisateurService::class);
        $hashBefore = $widgetUserService->getRefreshVersionHash([], $adminFormateurUser);

        $v1Step = WorkflowValidationSession::where('code', 'V1')->firstOrFail();
        SessionValidation::create([
            'session_formation_id' => $session2->id,
            'workflow_validation_session_id' => $v1Step->id,
            'user_id' => $adminFormateurUser->id,
            'validated_at' => now(),
            'reference' => 'SV-WG-' . $uid,
        ]);

        $hashAfter = $widgetUserService->getRefreshVersionHash([], $adminFormateurUser);
        $this->assertNotSame($hashBefore, $hashAfter);
    }
}
