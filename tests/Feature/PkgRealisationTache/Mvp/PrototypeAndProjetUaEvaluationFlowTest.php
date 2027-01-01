<?php

namespace Tests\Feature\PkgRealisationTache\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;
use Modules\PkgApprentissage\Models\EtatRealisationCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationModule;
use Modules\PkgApprentissage\Models\EtatRealisationUa;
use Modules\PkgApprentissage\Models\RealisationChapitre;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationMicroCompetence;
use Modules\PkgApprentissage\Models\RealisationModule;
use Modules\PkgApprentissage\Models\RealisationUa;
use Modules\PkgApprentissage\Models\RealisationUaProjet;
use Modules\PkgApprentissage\Models\RealisationUaPrototype;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\App\Enums\TypeChapitreEnum;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\Competence;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\MobilisationUa;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\Module;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Tests\TestCase;

class PrototypeAndProjetUaEvaluationFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(ActiveRoleService::class)->clearCache();
    }

    public function test_prototype_live_coding_and_n3_projet_ua_evaluations_sync_both_ways_and_expose_tutorial_feedback(): void
    {
        $uid = Str::upper(Str::random(5));

        $formRole = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $appRole = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);
        foreach ([
            'index-realisationTache',
            'edit-realisationTache',
            'index-realisationUaPrototype',
            'edit-realisationUaPrototype',
            'index-realisationUaProjet',
            'edit-realisationUaProjet',
        ] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
            $formRole->givePermissionTo($perm);
        }
        $appRole->givePermissionTo(Permission::firstOrCreate(['name' => 'index-realisationTache', 'guard_name' => 'web']));
        $appRole->givePermissionTo(Permission::firstOrCreate(['name' => 'edit-realisationTache', 'guard_name' => 'web']));

        $formUser = User::create([
            'name' => 'Form Eval ' . $uid,
            'email' => 'form-eval-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FE-' . $uid,
            'must_change_password' => false,
        ]);
        $formUser->assignRole($formRole);
        Auth::login($formUser);

        $appUser = User::create([
            'name' => 'App Eval ' . $uid,
            'email' => 'app-eval-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-AE-' . $uid,
            'must_change_password' => false,
        ]);
        $appUser->assignRole($appRole);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-EV-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FLEV-' . $uid,
            'nom' => 'Filière EV ' . $uid,
            'reference' => 'FL-EV-' . $uid,
        ]);
        $sysColor = SysColor::first() ?? SysColor::create([
            'name' => 'color-ev-' . $uid,
            'hex' => '#10b981',
            'reference' => 'CLR-EV-' . $uid,
        ]);
        $formateur = Formateur::create([
            'matricule' => 'MAT-EV-' . $uid,
            'nom' => 'TrainerEV',
            'prenom' => $uid,
            'email' => $formUser->email,
            'user_id' => $formUser->id,
            'reference' => 'FMT-EV-' . $uid,
        ]);
        $groupe = Groupe::create([
            'code' => 'G-EV-' . $uid,
            'nom' => 'Groupe EV ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-EV-' . $uid,
        ]);
        $formateur->groupes()->sync([$groupe->id]);

        $apprenant = Apprenant::create([
            'matricule' => 'AEV-' . $uid,
            'nom' => 'Student',
            'prenom' => $uid,
            'nom_arab' => 'طالب',
            'prenom_arab' => $uid,
            'tele_num' => '0600000201',
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $appUser->id,
            'reference' => 'APP-EV-' . $uid,
        ]);
        $groupe->apprenants()->sync([$apprenant->id]);

        $module = Module::create([
            'code' => 'MEV-' . $uid,
            'nom' => 'Module EV ' . $uid,
            'masse_horaire' => 40,
            'filiere_id' => $filiere->id,
            'isHaveUa' => true,
            'reference' => 'MOD-EV-' . $uid,
        ]);
        $competence = Competence::create([
            'code' => 'CEV-' . $uid,
            'mini_code' => 'C' . substr($uid, 0, 2),
            'nom' => 'Competence EV ' . $uid,
            'module_id' => $module->id,
            'reference' => 'CMP-EV-' . $uid,
        ]);
        $micro = MicroCompetence::create([
            'ordre' => 1,
            'code' => 'MCEV-' . $uid,
            'titre' => 'Micro EV ' . $uid,
            'sous_titre' => 'Sous EV ' . $uid,
            'competence_id' => $competence->id,
            'reference' => 'MC-EV-' . $uid,
        ]);
        $ua1 = UniteApprentissage::create([
            'ordre' => 1,
            'code' => 'UA1-' . $uid,
            'nom' => 'UA Architecture Laravel ' . $uid,
            'micro_competence_id' => $micro->id,
            'reference' => 'UA1-REF-' . $uid,
        ]);
        $ua2 = UniteApprentissage::create([
            'ordre' => 2,
            'code' => 'UA2-' . $uid,
            'nom' => 'UA Tests Feature ' . $uid,
            'micro_competence_id' => $micro->id,
            'reference' => 'UA2-REF-' . $uid,
        ]);

        $chapValid = Chapitre::create([
            'ordre' => 1,
            'code' => 'CHV-' . $uid,
            'nom' => 'Tutoriel Modèles Eloquent ' . $uid,
            'type_chapitre' => TypeChapitreEnum::TUTO_SEQUENCE->value,
            'unite_apprentissage_id' => $ua1->id,
            'reference' => 'CHV-REF-' . $uid,
        ]);
        $chapTodo = Chapitre::create([
            'ordre' => 2,
            'code' => 'CHT-' . $uid,
            'nom' => 'Tutoriel Migrations ' . $uid,
            'type_chapitre' => TypeChapitreEnum::TUTO_SEQUENCE->value,
            'unite_apprentissage_id' => $ua1->id,
            'reference' => 'CHT-REF-' . $uid,
        ]);

        $etatMod = EtatRealisationModule::first() ?? EtatRealisationModule::create(['ordre' => 1, 'code' => 'TODO_M_' . $uid, 'nom' => 'À faire', 'sys_color_id' => $sysColor->id, 'reference' => 'ERM-' . $uid]);
        $etatComp = EtatRealisationCompetence::first() ?? EtatRealisationCompetence::create(['ordre' => 1, 'code' => 'TODO_C_' . $uid, 'nom' => 'À faire', 'sys_color_id' => $sysColor->id, 'reference' => 'ERC-' . $uid]);
        $etatMc = EtatRealisationMicroCompetence::first() ?? EtatRealisationMicroCompetence::create(['ordre' => 1, 'code' => 'TODO_MC_' . $uid, 'nom' => 'À faire', 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => false, 'reference' => 'ERMC-' . $uid]);
        $etatUa = EtatRealisationUa::first() ?? EtatRealisationUa::create(['ordre' => 1, 'code' => 'TODO_UA_' . $uid, 'nom' => 'À faire', 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => false, 'reference' => 'ERUA-' . $uid]);
        $etatChapDone = EtatRealisationChapitre::where('code', 'DONE')->first()
            ?? EtatRealisationChapitre::create(['ordre' => 7, 'code' => 'DONE', 'nom' => 'Terminé', 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => true, 'reference' => 'DONE-' . $uid]);
        $etatChapTodo = EtatRealisationChapitre::where('code', 'IN_PROGRESS')->first()
            ?? EtatRealisationChapitre::create(['ordre' => 2, 'code' => 'IN_PROGRESS', 'nom' => 'En cours', 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => false, 'reference' => 'INP-' . $uid]);

        $realMod = RealisationModule::create(['module_id' => $module->id, 'apprenant_id' => $apprenant->id, 'etat_realisation_module_id' => $etatMod->id, 'reference' => 'RMOD-' . $uid]);
        $realComp = RealisationCompetence::create(['competence_id' => $competence->id, 'realisation_module_id' => $realMod->id, 'apprenant_id' => $apprenant->id, 'etat_realisation_competence_id' => $etatComp->id, 'reference' => 'RCMP-' . $uid]);
        $realMc = RealisationMicroCompetence::create(['micro_competence_id' => $micro->id, 'realisation_competence_id' => $realComp->id, 'apprenant_id' => $apprenant->id, 'etat_realisation_micro_competence_id' => $etatMc->id, 'reference' => 'RMCP-' . $uid]);
        $realUa1 = RealisationUa::create(['unite_apprentissage_id' => $ua1->id, 'realisation_micro_competence_id' => $realMc->id, 'etat_realisation_ua_id' => $etatUa->id, 'reference' => 'RUA1-' . $uid]);
        $realUa2 = RealisationUa::create(['unite_apprentissage_id' => $ua2->id, 'realisation_micro_competence_id' => $realMc->id, 'etat_realisation_ua_id' => $etatUa->id, 'reference' => 'RUA2-' . $uid]);

        $projet = Projet::create([
            'ordre' => 1,
            'titre' => 'Projet EV ' . $uid,
            'formateur_id' => $formateur->id,
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'travail_a_faire' => '<p>Travail</p>',
            'critere_de_travail' => '<p>Critères</p>',
            'is_auto_calcule_note_realisation' => false,
            'reference' => 'PRJ-EV-' . $uid,
        ]);

        MobilisationUa::create([
            'projet_id' => $projet->id,
            'unite_apprentissage_id' => $ua1->id,
            'bareme_evaluation_prototype' => 4,
            'bareme_evaluation_projet' => 6,
            'reference' => 'MOB1-' . $uid,
        ]);
        MobilisationUa::create([
            'projet_id' => $projet->id,
            'unite_apprentissage_id' => $ua2->id,
            'bareme_evaluation_prototype' => 6,
            'bareme_evaluation_projet' => 8,
            'reference' => 'MOB2-' . $uid,
        ]);

        $phaseN3 = PhaseEvaluation::where('code', 'N3')->first()
            ?? PhaseEvaluation::create(['ordre' => 3, 'code' => 'N3', 'libelle' => 'N3 - Projet', 'coefficient' => 1, 'reference' => 'N3-' . $uid]);

        // Tâche Live Coding sans phase N2 explicite -> doit tout de même évaluer RealisationUaPrototype
        $tacheLc = Tache::create([
            'ordre' => 1,
            'priorite' => 1,
            'titre' => 'Live Coding Prototype ' . $uid,
            'projet_id' => $projet->id,
            'is_live_coding_task' => true,
            'note' => 10,
            'reference' => 'TCH-LC-' . $uid,
        ]);
        $tacheN3 = Tache::create([
            'ordre' => 2,
            'priorite' => 2,
            'titre' => 'Réalisation Projet N3 ' . $uid,
            'projet_id' => $projet->id,
            'phase_evaluation_id' => $phaseN3->id,
            'note' => 14,
            'reference' => 'TCH-N3-' . $uid,
        ]);
        $tacheTuto1 = Tache::create(['ordre' => 3, 'priorite' => 3, 'titre' => 'Tuto Modèles ' . $uid, 'projet_id' => $projet->id, 'chapitre_id' => $chapValid->id, 'reference' => 'TT1-' . $uid]);
        $tacheTuto2 = Tache::create(['ordre' => 4, 'priorite' => 4, 'titre' => 'Tuto Migrations ' . $uid, 'projet_id' => $projet->id, 'chapitre_id' => $chapTodo->id, 'reference' => 'TT2-' . $uid]);

        $aff = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'date_fin' => now()->addDays(5)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-EV-' . $uid,
        ]);
        $etatRp = EtatsRealisationProjet::first() ?? EtatsRealisationProjet::create(['titre' => 'En cours', 'code' => 'IN_PROGRESS_' . $uid, 'ordre' => 1, 'sys_color_id' => $sysColor->id, 'reference' => 'ERP-EV-' . $uid]);
        $rp = RealisationProjet::firstOrCreate(
            ['affectation_projet_id' => $aff->id, 'apprenant_id' => $apprenant->id],
            ['etats_realisation_projet_id' => $etatRp->id, 'date_debut' => now()->subDays(4), 'reference' => 'RP-EV-' . $uid]
        );

        $wfApproved = WorkflowTache::where('code', WorkflowTacheEnum::APPROVED->value)->first()
            ?? WorkflowTache::create(['code' => WorkflowTacheEnum::APPROVED->value, 'titre' => 'Validé', 'ordre' => 10, 'sys_color_id' => $sysColor->id, 'reference' => 'WF-APP-' . $uid]);
        $wfInProgress = WorkflowTache::where('code', WorkflowTacheEnum::IN_PROGRESS->value)->first()
            ?? WorkflowTache::create(['code' => WorkflowTacheEnum::IN_PROGRESS->value, 'titre' => 'En cours', 'ordre' => 2, 'sys_color_id' => $sysColor->id, 'reference' => 'WF-INP-' . $uid]);

        $etatApproved = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfApproved->id, 'formateur_id' => $formateur->id],
            ['nom' => 'Validé ' . $uid, 'sys_color_id' => $sysColor->id, 'ordre' => 10, 'is_editable_only_by_formateur' => true, 'reference' => 'ET-APP-' . $uid]
        );
        $etatInProgress = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfInProgress->id, 'formateur_id' => $formateur->id],
            ['nom' => 'En cours ' . $uid, 'sys_color_id' => $sysColor->id, 'ordre' => 2, 'is_editable_only_by_formateur' => false, 'reference' => 'ET-INP-' . $uid]
        );

        $rtLc = RealisationTache::firstWhere(['tache_id' => $tacheLc->id, 'realisation_projet_id' => $rp->id])
            ?? RealisationTache::create([
                'tache_id' => $tacheLc->id,
                'realisation_projet_id' => $rp->id,
                'tache_affectation_id' => TacheAffectation::firstOrCreate(['tache_id' => $tacheLc->id, 'affectation_projet_id' => $aff->id], ['reference' => 'TALC-' . $uid])->id,
                'etat_realisation_tache_id' => $etatInProgress->id,
                'reference' => 'RT-LC-' . $uid,
            ]);
        $rtN3 = RealisationTache::firstWhere(['tache_id' => $tacheN3->id, 'realisation_projet_id' => $rp->id])
            ?? RealisationTache::create([
                'tache_id' => $tacheN3->id,
                'realisation_projet_id' => $rp->id,
                'tache_affectation_id' => TacheAffectation::firstOrCreate(['tache_id' => $tacheN3->id, 'affectation_projet_id' => $aff->id], ['reference' => 'TAN3-' . $uid])->id,
                'etat_realisation_tache_id' => $etatInProgress->id,
                'reference' => 'RT-N3-' . $uid,
            ]);
        $rtTuto1 = RealisationTache::firstWhere(['tache_id' => $tacheTuto1->id, 'realisation_projet_id' => $rp->id])
            ?? RealisationTache::create([
                'tache_id' => $tacheTuto1->id,
                'realisation_projet_id' => $rp->id,
                'tache_affectation_id' => TacheAffectation::firstOrCreate(['tache_id' => $tacheTuto1->id, 'affectation_projet_id' => $aff->id], ['reference' => 'TAT1-' . $uid])->id,
                'etat_realisation_tache_id' => $etatApproved->id,
                'remarques_formateur' => 'Bonne maîtrise des relations Eloquent ' . $uid,
                'reference' => 'RTT1-' . $uid,
            ]);
        $rtTuto1->update(['etat_realisation_tache_id' => $etatApproved->id, 'remarques_formateur' => 'Bonne maîtrise des relations Eloquent ' . $uid]);

        $rtTuto2 = RealisationTache::firstWhere(['tache_id' => $tacheTuto2->id, 'realisation_projet_id' => $rp->id])
            ?? RealisationTache::create([
                'tache_id' => $tacheTuto2->id,
                'realisation_projet_id' => $rp->id,
                'tache_affectation_id' => TacheAffectation::firstOrCreate(['tache_id' => $tacheTuto2->id, 'affectation_projet_id' => $aff->id], ['reference' => 'TAT2-' . $uid])->id,
                'etat_realisation_tache_id' => $etatInProgress->id,
                'remarques_formateur' => 'Ajouter les index étrangers ' . $uid,
                'reference' => 'RTT2-' . $uid,
            ]);
        $rtTuto2->update(['etat_realisation_tache_id' => $etatInProgress->id, 'remarques_formateur' => 'Ajouter les index étrangers ' . $uid]);

        RealisationChapitre::updateOrCreate(
            ['chapitre_id' => $chapValid->id, 'realisation_ua_id' => $realUa1->id],
            ['realisation_tache_id' => $rtTuto1->id, 'etat_realisation_chapitre_id' => $etatChapDone->id, 'reference' => 'RCV-' . $uid]
        );
        RealisationChapitre::updateOrCreate(
            ['chapitre_id' => $chapTodo->id, 'realisation_ua_id' => $realUa1->id],
            ['realisation_tache_id' => $rtTuto2->id, 'etat_realisation_chapitre_id' => $etatChapTodo->id, 'reference' => 'RCT-' . $uid]
        );

        // 1. Live Coding -> notation globale répartie en 0.25 sur RealisationUaPrototype
        $this->actingAs($formUser)
            ->postJson(route('realisationTaches.repartirNoteUa', ['realisationTache' => $rtLc->id]), [
                'note' => 7.5,
                'ua_type' => 'prototype',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.note', 7.5)
            ->assertJsonPath('data.count', 2);

        $protos = RealisationUaPrototype::where('realisation_tache_id', $rtLc->id)->orderBy('id')->get();
        $this->assertCount(2, $protos);
        $this->assertSame(7.5, round((float) $protos->sum('note'), 2));
        $this->assertSame(7.5, (float) $rtLc->fresh()->note);

        // 2. Notation Unité par Unité -> met à jour RealisationTache.note immédiatement sans écraser l'autre unité
        $proto1 = $protos->firstWhere('realisation_ua_id', $realUa1->id);
        $proto2 = $protos->firstWhere('realisation_ua_id', $realUa2->id);
        $proto2OriginalNote = (float) $proto2->note;

        $this->actingAs($formUser)
            ->putJson(route('realisationUaPrototypes.update', ['realisationUaPrototype' => $proto1->id]), [
                'note' => 3.75,
            ])
            ->assertOk();

        $this->assertSame($proto2OriginalNote, (float) $proto2->fresh()->note);
        $this->assertSame(round(3.75 + $proto2OriginalNote, 2), (float) $rtLc->fresh()->note);

        // 3. N3 -> notation Unité par Unité sur RealisationUaProjet
        $projetUa1 = RealisationUaProjet::where('realisation_tache_id', $rtN3->id)->where('realisation_ua_id', $realUa1->id)->first();
        $this->assertNotNull($projetUa1);

        $this->actingAs($formUser)
            ->patchJson(route('realisationUaProjets.patchInline', ['id' => $projetUa1->id]), [
                'changes' => [
                    'note' => 5.25,
                ],
            ])
            ->assertOk();

        $this->assertSame(5.25, (float) $rtN3->fresh()->note);

        // 4. Exposition JSON : titre UA + tutoriels Validé / Non Validé + remarques fixées
        $uapRows = $this->actingAs($formUser)
            ->getJson(route('realisationUaPrototypes.index', ['filters' => ['realisation_tache_id' => $rtLc->id]]))
            ->assertOk()
            ->json('data');

        $ua1Payload = collect($uapRows)->firstWhere('realisation_ua_id', $realUa1->id);
        $this->assertNotNull($ua1Payload);
        $this->assertStringContainsString('UA Architecture Laravel ' . $uid, $ua1Payload['ua_label']);
        $chapitres = collect($ua1Payload['chapitres_list']);
        $this->assertCount(2, $chapitres);

        $tutoValidRow = $chapitres->firstWhere('realisation_tache_id', $rtTuto1->id);
        $tutoTodoRow = $chapitres->firstWhere('realisation_tache_id', $rtTuto2->id);
        $this->assertSame('Validé', $tutoValidRow['validation_label']);
        $this->assertArrayNotHasKey('etat_nom', $tutoValidRow);
        $this->assertArrayNotHasKey('chapitre_nom', $tutoValidRow);
        $this->assertStringContainsString('Bonne maîtrise des relations Eloquent ' . $uid, $tutoValidRow['comment_excerpt']);
        $this->assertSame('Non Validé', $tutoTodoRow['validation_label']);
        $this->assertStringContainsString('Ajouter les index étrangers ' . $uid, $tutoTodoRow['comment_excerpt']);

        // 4b. Édition en masse sur RealisationUaPrototype -> synchronise aussi RealisationTache.note
        $this->actingAs($formUser)
            ->postJson(route('realisationUaPrototypes.bulkUpdate'), [
                'realisationUaPrototype_ids' => [$proto1->id, $proto2->id],
                'fields_modifiables' => ['note'],
                'note' => 3.5,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(3.5, (float) $proto1->fresh()->note);
        $this->assertSame(3.5, (float) $proto2->fresh()->note);
        $this->assertSame(7.0, (float) $rtLc->fresh()->note);

        // 4c. Répartition globale Prototype avec is_auto_calcule_note_realisation = true -> propage vers RealisationUaProjet & rtN3
        $projet->update(['is_auto_calcule_note_realisation' => true]);
        $projetUa2 = RealisationUaProjet::where('realisation_tache_id', $rtN3->id)->where('realisation_ua_id', $realUa2->id)->first();
        $this->assertNotNull($projetUa2);

        $this->actingAs($formUser)
            ->postJson(route('realisationTaches.repartirNoteUa', ['realisationTache' => $rtLc->id]), [
                'note' => 5.0,
                'ua_type' => 'prototype',
            ])
            ->assertOk()
            ->assertJsonPath('data.note', 5);

        $expectedProjet1 = round(((((float) $proto1->fresh()->note) / 4) * 6) * 4) / 4;
        $expectedProjet2 = round(((((float) $proto2->fresh()->note) / 6) * 8) * 4) / 4;
        $this->assertSame($expectedProjet1, (float) $projetUa1->fresh()->note);
        $this->assertSame($expectedProjet2, (float) $projetUa2->fresh()->note);
        $this->assertSame(round($expectedProjet1 + $expectedProjet2, 2), (float) $rtN3->fresh()->note);

        // 4d. Modification directe de note via Edit RealisationTache refusée sur tâche UA (422), autosave sans changement autorisé (200)
        if ($rtLc->dateDebut === null) {
            $rtLc->dateDebut = now();
            $rtLc->saveQuietly();
        }
        $this->actingAs($formUser)
            ->putJson(route('realisationTaches.update', ['realisationTache' => $rtLc->id]), [
                'tache_id' => $rtLc->tache_id,
                'etat_realisation_tache_id' => $rtLc->etat_realisation_tache_id,
                'note' => 8.0,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['note']);

        $this->actingAs($formUser)
            ->putJson(route('realisationTaches.update', ['realisationTache' => $rtLc->id]), [
                'tache_id' => $rtLc->tache_id,
                'etat_realisation_tache_id' => $rtLc->etat_realisation_tache_id,
                'note' => 5.0,
            ])
            ->assertOk();

        // 4e. Réinitialisation par répartition (note = null) -> réinitialise aussi RealisationUaProjet & rtN3
        $this->actingAs($formUser)
            ->postJson(route('realisationTaches.repartirNoteUa', ['realisationTache' => $rtLc->id]), [
                'note' => null,
                'ua_type' => 'prototype',
            ])
            ->assertOk();

        $this->assertNull($proto1->fresh()->note);
        $this->assertNull($projetUa1->fresh()->note);
        $this->assertNull($projetUa2->fresh()->note);
        $this->assertNull($rtN3->fresh()->note);

        // 5. Gapp Native sur RealisationUaPrototype / RealisationUaProjet, pas 0.25 et libellés Edit (Éditer vs Évaluer)
        $this->assertFileDoesNotExist(base_path('modules/PkgApprentissage/resources/views/realisationUaPrototype/custom/_fields.blade.php'));
        $this->assertFileDoesNotExist(base_path('modules/PkgApprentissage/resources/views/realisationUaProjet/custom/_fields.blade.php'));

        $protoTable = file_get_contents(base_path('modules/PkgApprentissage/resources/views/realisationUaPrototype/_table.blade.php'));
        $projetTable = file_get_contents(base_path('modules/PkgApprentissage/resources/views/realisationUaProjet/_table.blade.php'));
        $this->assertStringContainsString('step="0.25"', (string) $protoTable);
        $this->assertStringContainsString('min="0"', (string) $protoTable);
        $this->assertStringContainsString(':max="item.bareme_num > 0 ? item.bareme_num : null"', (string) $protoTable);
        $this->assertStringContainsString('step="0.25"', (string) $projetTable);
        $this->assertStringContainsString('min="0"', (string) $projetTable);
        $this->assertStringContainsString(':max="item.bareme_num > 0 ? item.bareme_num : null"', (string) $projetTable);

        // StepRule(0.25) rejette un incrément non multiple de 0.25
        $this->actingAs($formUser)
            ->putJson(route('realisationUaPrototypes.update', ['realisationUaPrototype' => $proto1->id]), [
                'realisation_tache_id' => $rtLc->id,
                'realisation_ua_id' => $realUa1->id,
                'note' => 3.10,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['note']);

        $formRtHtml = $this->actingAs($formUser)->get(route('realisationTaches.index'))->assertOk()->getContent();
        $this->assertStringContainsString('data-aui-ua-global-note-bar', $formRtHtml);
        $this->assertStringContainsString('data-aui-ua-job-progress', $formRtHtml);
        $this->assertStringContainsString('data-aui-booting', $formRtHtml);
        $this->assertStringContainsString('$store.rtModals.hasUaEvaluation(channel, mode)', $formRtHtml);
        $this->assertStringContainsString('$store.rtModals.isNotePendingMeta(channel, mode)', $formRtHtml);
        $this->assertStringContainsString('fas fa-table text-xs', $formRtHtml);
        $this->assertStringNotContainsString('class="fa-table', $formRtHtml);
        $this->assertStringContainsString('Évaluer', $formRtHtml);

        $this->actingAs($appUser);
        Auth::login($appUser);
        app(ActiveRoleService::class)->clearCache();
        $appRtHtml = $this->actingAs($appUser)->get(route('realisationTaches.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Éditer', $appRtHtml);
    }
}
