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
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\App\Enums\TypeChapitreEnum;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Tests\TestCase;

class RealisationTacheUxPresentationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(ActiveRoleService::class)->clearCache();
    }

    public function test_serialize_item_strips_tuto_sequence_and_numeric_prefixes_while_preserving_metadata(): void
    {
        $uid = Str::upper(Str::random(5));

        $formRole = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $appRole = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);
        $perm = Permission::firstOrCreate(['name' => 'index-realisationTache', 'guard_name' => 'web']);
        $formRole->givePermissionTo($perm);

        $formUser = User::create([
            'name' => 'Form UX ' . $uid,
            'email' => 'form-ux-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FUX-' . $uid,
            'must_change_password' => false,
        ]);
        $formUser->assignRole($formRole);
        Auth::login($formUser);

        $appUser = User::create([
            'name' => 'App UX ' . $uid,
            'email' => 'app-ux-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-AUX-' . $uid,
            'must_change_password' => false,
        ]);
        $appUser->assignRole($appRole);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-UX-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FLUX-' . $uid,
            'nom' => 'Filière UX ' . $uid,
            'reference' => 'FL-UX-' . $uid,
        ]);
        $sysColor = SysColor::first() ?? SysColor::create([
            'name' => 'color-ux-' . $uid,
            'hex' => '#3b82f6',
            'reference' => 'CLR-UX-' . $uid,
        ]);
        $formateur = Formateur::create([
            'matricule' => 'MAT-FUX-' . $uid,
            'nom' => 'UxTrainer',
            'prenom' => $uid,
            'email' => $formUser->email,
            'user_id' => $formUser->id,
            'reference' => 'FRM-UX-' . $uid,
        ]);
        $groupe = Groupe::create([
            'code' => 'GRPUX-' . $uid,
            'nom' => 'Groupe UX ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-UX-' . $uid,
        ]);
        $formateur->groupes()->sync([$groupe->id]);

        $apprenant = Apprenant::create([
            'nom' => 'AppUX',
            'prenom' => $uid,
            'nom_arab' => 'طالب',
            'prenom_arab' => $uid,
            'tele_num' => '0600000099',
            'sexe' => 'M',
            'matricule' => 'MAT-AUX-' . $uid,
            'reference' => 'APP-UX-' . $uid,
            'actif' => true,
            'user_id' => $appUser->id,
        ]);
        $apprenant->groupes()->sync([$groupe->id]);

        $ua = UniteApprentissage::query()->first();
        $chapitre = $ua ? Chapitre::create([
            'ordre' => 7,
            'code' => 'CH-UX-' . $uid,
            'nom' => 'Organiser les cas d\'utilisation par Acteur et par Sprint',
            'lien' => 'https://example.test/tuto-sequence-' . strtolower($uid),
            'type_chapitre' => TypeChapitreEnum::TUTO_SEQUENCE->value,
            'unite_apprentissage_id' => $ua->id,
            'reference' => 'ch-ux-' . strtolower($uid),
        ]) : null;

        $projet = Projet::create([
            'ordre' => 1,
            'filiere_id' => $filiere->id,
            'formateur_id' => $formateur->id,
            'groupe_id' => $groupe->id,
            'titre' => 'Projet UX ' . $uid,
            'travail_a_faire' => '<p>T</p>',
            'critere_de_travail' => '<p>C</p>',
            'reference' => 'PRJ-UX-' . $uid,
        ]);
        $tache = Tache::create([
            'ordre' => 7,
            'priorite' => 7,
            'titre' => "Tutoriel : Organiser les cas d'utilisation par Acteur et par Sprint (Itération 1 — Sprint 1)",
            'projet_id' => $projet->id,
            'chapitre_id' => $chapitre?->id,
            'is_live_coding_task' => false,
            'reference' => 'TCH-UX-' . $uid,
        ]);
        $aff = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-UX-' . $uid,
        ]);
        $rp = RealisationProjet::firstOrCreate(
            ['affectation_projet_id' => $aff->id, 'apprenant_id' => $apprenant->id],
            ['reference' => 'RP-UX-' . $uid]
        );
        $wfTodo = WorkflowTache::firstOrCreate(
            ['code' => WorkflowTacheEnum::TODO->value],
            ['titre' => 'À faire', 'sys_color_id' => $sysColor->id, 'reference' => 'WF-TODO']
        );
        $etatTodo = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfTodo->id, 'formateur_id' => $formateur->id],
            ['nom' => 'À faire UX', 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => false, 'reference' => 'ET-UX-' . $uid]
        );
        $rt = RealisationTache::firstWhere(['tache_id' => $tache->id, 'realisation_projet_id' => $rp->id])
            ?? RealisationTache::create([
                'tache_id' => $tache->id,
                'realisation_projet_id' => $rp->id,
                'etat_realisation_tache_id' => $etatTodo->id,
                'reference' => 'RT-UX-' . $uid,
            ]);

        $serialized = app(RealisationTacheService::class)->serializeItem($rt->fresh(['tache.chapitre', 'etatRealisationTache', 'realisationProjet.affectationProjet.projet']));

        $this->assertSame(
            "Organiser les cas d'utilisation par Acteur et par Sprint (Itération 1 — Sprint 1)",
            $serialized['tache_display_title']
        );
        $this->assertStringNotContainsString('Tuto Séquence', $serialized['tache_display_title']);
        $this->assertStringNotContainsString('Tutoriel :', $serialized['tache_display_title']);
        $this->assertSame(7, $serialized['tache_number']);
        if ($chapitre) {
            $this->assertSame('Tuto Séquence', $serialized['type_chapitre_label']);
            $this->assertSame($chapitre->lien, $serialized['chapitre_url']);
        }
    }

    public function test_realisation_tache_views_expose_tutorial_title_link_dedicated_filter_button_and_activeui_primitives(): void
    {
        $tableSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_table.blade.php'));
        $kanbanSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_kanban.blade.php'));
        $evalSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_table_evaluation.blade.php'));
        $fieldsSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_fields.blade.php'));
        $componentsCss = file_get_contents(resource_path('css/design-system/components.css'));

        $this->assertNotFalse($tableSource);
        $this->assertNotFalse($kanbanSource);
        $this->assertNotFalse($evalSource);
        $this->assertNotFalse($fieldsSource);
        $this->assertNotFalse($componentsCss);

        // Tableau : lien tutoriel sur le titre, bouton dédié filtre réalisations tâche, barre .aui-progress,
        // séparation de lignes .aui-table-rich + is-selected, liste livrables fluide sans cadre et zéro "Sans Live Coding"
        $this->assertStringContainsString('aui-table-rich', $tableSource);
        $this->assertStringContainsString("'is-selected': selectedIds.includes(item.id)", $tableSource);
        $this->assertStringContainsString('data-aui-livrables-flat-list', $tableSource);
        $livrablesSection = substr($tableSource, (int) strpos($tableSource, 'data-aui-livrables-flat-list'));
        $this->assertStringNotContainsString("borderColor: 'var(--aui-status-warning-border)'", $livrablesSection);
        $this->assertStringNotContainsString('rounded-md border px-2.5', $livrablesSection);
        $this->assertStringContainsString('data-aui-tache-tutorial-link', $tableSource);
        $this->assertStringContainsString('data-aui-filter-tache-btn', $tableSource);
        $this->assertStringContainsString('aui-progress', $tableSource);
        $this->assertStringNotContainsString('Sans Live Coding', $tableSource);

        // CSS ActiveUI : primitive .aui-table-rich présente
        $this->assertStringContainsString('.aui-table-rich tbody td', $componentsCss);
        $this->assertStringContainsString('.aui-table-rich tbody tr:nth-child(even) td', $componentsCss);

        // Kanban & Édition : titre lien tutoriel direct
        $this->assertStringContainsString('data-aui-tache-tutorial-link', $kanbanSource);
        $this->assertStringContainsString('data-aui-tache-tutorial-link', $fieldsSource);

        // Évaluation : badge ActiveUI .aui-syscolor-badge + .aui-table-rich (zéro backgroundColor brut + text-white)
        $this->assertStringContainsString('aui-table-rich', $evalSource);
        $this->assertStringContainsString('data-aui-tache-tutorial-link', $evalSource);
        $this->assertStringContainsString('aui-syscolor-badge', $evalSource);
        $this->assertStringNotContainsString('backgroundColor: item.etat_color', $evalSource);
    }
}
