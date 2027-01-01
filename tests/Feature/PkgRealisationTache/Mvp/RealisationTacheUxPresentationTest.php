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

        // Vérification HTTP : le rendu complet de l'écran compile proprement avec fil d'Ariane Topbar,
        // sélecteurs rapides stats, barre de filtres Gapp Native et actions primary_kebab
        $response = $this->actingAs($formUser)->get(route('realisationTaches.index'));
        $response->assertOk();
        $response->assertSee('data-aui-topbar-breadcrumb', false);
        $response->assertSee('data-aui-unified-header', false);
        $response->assertSee('data-aui-header-stats', false);
        $response->assertSee('data-aui-filter-reset-btn', false);
        $response->assertSee('data-aui-tooltip="Réinitialiser les filtres"', false);
        $response->assertSee('aui-filter-bar', false);
        $response->assertSee('data-gapp-active-chips', false);
        $response->assertSee('data-gapp-row-actions="primary_kebab"', false);
        $response->assertSee('data-aui-row-kebab', false);
        $response->assertSee('Évaluer', false);

        // Sur le bloc principal RealisationTache (hors sous-modales embarquées), pas de barre stats séparée,
        // pas de "Supprimer filtre" ni "Fixer"
        $html = $response->getContent();
        $mainStart = strpos($html, 'id="realisationtache-crud"');
        $tableSectionPos = strpos($html, 'id="realisationtache-crud-table"');
        $mainEnd = $tableSectionPos !== false ? strpos($html, '</section>', $tableSectionPos) : false;
        $this->assertNotFalse($mainStart);
        $this->assertNotFalse($mainEnd);
        $mainCrudHtml = substr($html, $mainStart, $mainEnd - $mainStart);
        $this->assertStringNotContainsString('Supprimer filtre', $mainCrudHtml);
        $this->assertStringNotContainsString('togglePinFilters()', $mainCrudHtml);
        $this->assertStringNotContainsString('aui-card-header', $mainCrudHtml);
        $this->assertStringNotContainsString('data-aui-header-total', $mainCrudHtml);
        $this->assertStringNotContainsString('résultat(s) trouvé(s)', $mainCrudHtml);
        $this->assertStringNotContainsString('aui-syscolor-dot', $mainCrudHtml);
    }

    public function test_realisation_tache_views_expose_gapp_native_filters_five_columns_pills_and_kebab_actions(): void
    {
        $yamlSource = file_get_contents(base_path('gapp/entities/PkgRealisationTache/RealisationTache.yaml'));
        $indexSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/_index.blade.php'));
        $tableSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/_table.blade.php'));
        $colTacheSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/columns/tache_id.blade.php'));
        $colProgSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/columns/progression_classe.blade.php'));
        $colLivSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/columns/nombre_livrables.blade.php'));
        $kanbanSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_kanban.blade.php'));
        $evalSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_table_evaluation.blade.php'));
        $fieldsSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/_fields.blade.php'));
        $blockRecapSource = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/blocks/edit_recap.blade.php'));
        $componentsCss = file_get_contents(resource_path('css/design-system/components.css'));

        $this->assertFileDoesNotExist(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_index.blade.php'));
        $this->assertFileDoesNotExist(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_table.blade.php'));
        $this->assertFileDoesNotExist(base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_fields.blade.php'));

        $this->assertNotFalse($yamlSource);
        $this->assertNotFalse($indexSource);
        $this->assertNotFalse($tableSource);
        $this->assertNotFalse($colTacheSource);
        $this->assertNotFalse($colProgSource);
        $this->assertNotFalse($colLivSource);
        $this->assertNotFalse($kanbanSource);
        $this->assertNotFalse($evalSource);
        $this->assertNotFalse($fieldsSource);
        $this->assertNotFalse($blockRecapSource);
        $this->assertNotFalse($componentsCss);

        // YAML SSOT : directives Gapp Native filters & standard_actions déclarées
        $this->assertStringContainsString('filters:', $yamlSource);
        $this->assertStringContainsString('standard_actions:', $yamlSource);
        $this->assertStringContainsString('primary_actions:', $yamlSource);
        $this->assertStringContainsString('row_style: primary_kebab', $yamlSource);
        $this->assertStringContainsString('header_mode: unified', $yamlSource);
        $this->assertStringContainsString('table_style: rich', $yamlSource);

        // Index : en-tête unifié + stats intégrées à côté du titre (sans Supprimer filtre ni Fixer) + reset icône seule avec tooltip + filtres Gapp Native + chips actifs
        $this->assertStringContainsString('data-aui-topbar-breadcrumb', $indexSource);
        $this->assertStringContainsString('data-aui-unified-header', $indexSource);
        $this->assertStringContainsString('data-aui-header-stats', $indexSource);
        $this->assertStringContainsString(':show-filter-reset="false"', $indexSource);
        $this->assertStringContainsString(':show-pin="false"', $indexSource);
        $this->assertStringContainsString('data-aui-filter-reset-btn', $indexSource);
        $this->assertStringContainsString('aui-btn-icon-sm aui-tooltip aui-tooltip-end', $indexSource);
        $this->assertStringContainsString('aui-filter-bar', $indexSource);
        $this->assertStringContainsString('aui-filter-size-', $indexSource);
        $this->assertStringNotContainsString('md:col-span-3', $indexSource);
        $this->assertStringContainsString('data-gapp-active-chips', $indexSource);
        $this->assertStringContainsString('removeFilterChip(chip.key)', $indexSource);
        $this->assertStringNotContainsString('type_chapitre', $indexSource);

        // Tableau 5 colonnes natives + colonnes atomiques : .aui-table-rich, Progression classe pour tous les rôles, pilules livrables,
        // masquage anti-répétition Projet/Apprenant, bouton principal + <x-ui.row-kebab>
        $this->assertStringContainsString('aui-table-rich', $tableSource);
        $this->assertStringContainsString("'is-selected': selectedIds.includes(item.id)", $tableSource);
        $this->assertStringContainsString('data-aui-col-progression-classe', $colProgSource);
        $this->assertStringContainsString('data-aui-context-footer', $colTacheSource);
        $this->assertStringContainsString('data-aui-livrables-pills', $colLivSource);
        $this->assertStringContainsString('aui-deliverable-pill', $colLivSource);
        $this->assertStringContainsString('data-gapp-row-actions="primary_kebab"', $tableSource);
        $this->assertStringContainsString('data-gapp-primary-action="edit"', $tableSource);
        $this->assertStringContainsString('<x-ui.row-kebab>', $tableSource);
        $this->assertStringContainsString('data-aui-tache-tutorial-link', $colTacheSource);
        $this->assertStringContainsString('data-aui-filter-tache-btn', $colProgSource);
        $this->assertStringContainsString('aui-progress', $colProgSource);
        $this->assertStringNotContainsString('Sans Live Coding', $colTacheSource);

        // CSS ActiveUI : primitives .aui-table-rich, .aui-filter-bar, .aui-filter-chip, .aui-deliverable-pill, .aui-kebab-menu
        $this->assertStringContainsString('.aui-table-rich tbody td', $componentsCss);
        $this->assertStringContainsString('.aui-filter-bar-inline', $componentsCss);
        $this->assertStringContainsString('.aui-filter-chip', $componentsCss);
        $this->assertStringContainsString('.aui-deliverable-pill', $componentsCss);
        $this->assertStringContainsString('.aui-kebab-menu', $componentsCss);
        $this->assertStringContainsString('.aui-tabs', $componentsCss);
        $this->assertStringContainsString('.aui-tab.is-active', $componentsCss);
        $this->assertStringNotContainsString('--aui-status-danger-bg', $fieldsSource);

        // Kanban & Édition : titre lien tutoriel direct
        $this->assertStringContainsString('data-aui-tache-tutorial-link', $kanbanSource);
        $this->assertStringContainsString('data-aui-tache-tutorial-link', $blockRecapSource);

        // Évaluation : badge ActiveUI .aui-syscolor-badge + .aui-table-rich
        $this->assertStringContainsString('aui-table-rich', $evalSource);
        $this->assertStringContainsString('data-aui-tache-tutorial-link', $evalSource);
        $this->assertStringContainsString('aui-syscolor-badge', $evalSource);
        $this->assertStringNotContainsString('backgroundColor: item.etat_color', $evalSource);
    }
}
