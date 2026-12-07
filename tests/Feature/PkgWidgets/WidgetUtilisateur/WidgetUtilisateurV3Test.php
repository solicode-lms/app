<?php

namespace Tests\Feature\PkgWidgets\WidgetUtilisateur;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Controllers\Base\Admin3Controller;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Models\SysColor;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgWidgets\Controllers\WidgetController;
use Modules\PkgWidgets\Controllers\WidgetUtilisateurController;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Services\WidgetUtilisateurService;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class WidgetUtilisateurV3Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('widgets') || !Schema::hasTable('widget_utilisateurs')) {
                    config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                    DB::purge('mysql');
                }
            } catch (\Throwable $e) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        try {
            if (!Schema::hasTable('widgets') || !Schema::hasTable('widget_utilisateurs') || !Schema::hasColumn('widgets', 'type')) {
                $this->markTestSkipped('La migration V3 de PkgWidgets n est pas encore exécutée sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createWidgetUser(string $roleName): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );

        $permissions = [
            'index-widget',
            'show-widget',
            'create-widget',
            'store-widget',
            'edit-widget',
            'update-widget',
            'destroy-widget',
            'index-widgetUtilisateur',
            'show-widgetUtilisateur',
            'create-widgetUtilisateur',
            'store-widgetUtilisateur',
            'edit-widgetUtilisateur',
            'update-widgetUtilisateur',
            'destroy-widgetUtilisateur',
        ];
        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        $user = User::create([
            'name' => 'Widget User ' . $uid,
            'email' => "widget_{$roleName}_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => "widget_{$roleName}_{$uid}",
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_architecture_v3_and_cleanup_of_obsolete_entities_and_v1_views(): void
    {
        $this->assertInstanceOf(Base3Service::class, app(WidgetService::class));
        $this->assertInstanceOf(Base3Service::class, app(WidgetUtilisateurService::class));
        $this->assertInstanceOf(CrudController::class, app(WidgetController::class));
        $this->assertInstanceOf(Admin3Controller::class, app(WidgetController::class));
        $this->assertInstanceOf(CrudController::class, app(WidgetUtilisateurController::class));
        $this->assertInstanceOf(Admin3Controller::class, app(WidgetUtilisateurController::class));

        $this->assertFalse(Schema::hasTable('widget_operations'));
        $this->assertFalse(Schema::hasTable('widget_types'));
        $this->assertFalse(Schema::hasTable('section_widgets'));
        $this->assertFileDoesNotExist(base_path('modules/PkgWidgets/Services/WidgetServiceOld.php'));
        $this->assertDirectoryDoesNotExist(base_path('modules/PkgWidgets/Services/WidgetServiceTraits'));

        foreach (['widget', 'widgetUtilisateur'] as $dir) {
            foreach (['create.blade.php', 'edit.blade.php', 'show.blade.php', '_edit.blade.php'] as $file) {
                $this->assertFileDoesNotExist(base_path("modules/PkgWidgets/resources/views/{$dir}/{$file}"));
                $this->assertFileDoesNotExist(base_path("modules/PkgWidgets/resources/views/{$dir}/custom/{$file}"));
            }
        }
    }

    public function test_sync_from_code_loads_registry_idempotently(): void
    {
        $admin = $this->createWidgetUser(User::ADMIN);

        $first = $this->actingAs($admin)
            ->postJson('/admin/PkgWidgets/widgets/sync-from-code')
            ->assertOk()
            ->assertJsonPath('success', true);

        $registryCount = count(WidgetRegistry::all());
        $this->assertSame($registryCount, (int) $first->json('summary.total'));
        $this->assertGreaterThanOrEqual($registryCount, Widget::count());

        $second = $this->actingAs($admin)
            ->postJson('/admin/PkgWidgets/widgets/sync-from-code')
            ->assertOk()
            ->assertJsonPath('summary.created', 0)
            ->assertJsonPath('summary.existing', $registryCount);

        $this->assertSame($registryCount, (int) $second->json('summary.total'));

        $widgetsHtml = $this->actingAs($admin)
            ->get('/admin/PkgWidgets/widgets')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('widgets/sync-from-code', $widgetsHtml);

        $widgetsJson = $this->actingAs($admin)
            ->getJson('/admin/PkgWidgets/widgets')
            ->assertOk();
        $statsByCode = collect($widgetsJson->json('stats'))->keyBy('code');
        $this->assertTrue($statsByCode->has('type_table'));
        $this->assertGreaterThanOrEqual(1, (int) $statsByCode['type_table']['value']);
        $this->assertTrue($statsByCode->has('type_card'));
        $this->assertGreaterThanOrEqual(1, (int) $statsByCode['type_card']['value']);
    }

    public function test_dashboard_reads_widgets_without_writing_and_persists_lazy_preferences(): void
    {
        $formateur = $this->createWidgetUser(User::FORMATEUR);

        // S'assurer que le catalogue contient les widgets du code
        app(WidgetService::class)->syncFromRegistry();

        $this->assertSame(0, WidgetUtilisateur::where('user_id', $formateur->id)->count());

        // 1. Lecture directe en Vue Widgets (défaut) : 0 INSERT dans widget_utilisateurs
        $widgetsRes = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk()
            ->assertJsonPath('viewType', 'widgets')
            ->assertJsonPath('hiddenWidgets', []);

        $this->assertSame(0, WidgetUtilisateur::where('user_id', $formateur->id)->count());
        $items = $widgetsRes->json('data');
        $this->assertNotEmpty($items);
        $this->assertNull($items[0]['id']);
        $this->assertNotEmpty($items[0]['widget_html']);

        $firstWidgetId = (int) $items[0]['widget_id'];
        $secondWidgetId = (int) $items[1]['widget_id'];

        // 2. Masquage d'un widget (visible = false) -> écrit uniquement cette surcharge
        $this->actingAs($formateur)
            ->postJson('/admin/PkgWidgets/widgetUtilisateurs/save-preference', [
                'widget_id' => $firstWidgetId,
                'visible' => false,
            ])
            ->assertOk()
            ->assertJsonPath('item.visible', false);

        $this->assertSame(1, WidgetUtilisateur::where('user_id', $formateur->id)->count());

        // 3. Vue Widgets exclut le widget masqué et l'expose dans hiddenWidgets ; Vue Table le garde visible à gérer
        $afterHide = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk();
        $visibleIds = collect($afterHide->json('data'))->pluck('widget_id')->all();
        $this->assertNotContains($firstWidgetId, $visibleIds);
        $this->assertContains($firstWidgetId, collect($afterHide->json('hiddenWidgets'))->pluck('widget_id')->all());

        $tableRes = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?view_type=table')
            ->assertOk()
            ->assertJsonPath('viewType', 'table');
        $tableFirst = collect($tableRes->json('data'))->firstWhere('widget_id', $firstWidgetId);
        $this->assertNotNull($tableFirst);
        $this->assertFalse($tableFirst['visible']);
        $this->assertTrue($tableFirst['is_customized']);

        // 4. Réactivation (visible = true) puis drag-and-drop reorder
        $this->actingAs($formateur)
            ->postJson('/admin/PkgWidgets/widgetUtilisateurs/save-preference', [
                'widget_id' => $firstWidgetId,
                'visible' => true,
            ])
            ->assertOk()
            ->assertJsonPath('item.visible', true);

        $this->actingAs($formateur)
            ->postJson('/admin/PkgWidgets/widgetUtilisateurs/reorder', [
                'ordered_keys' => [$secondWidgetId, $firstWidgetId],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $reorderedRes = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk();
        $reorderedIds = collect($reorderedRes->json('data'))->pluck('widget_id')->take(2)->all();
        $this->assertSame([$secondWidgetId, $firstWidgetId], $reorderedIds);

        // 5. Réinitialisation : supprime les surcharges de l'utilisateur
        $this->actingAs($formateur)
            ->postJson('/admin/PkgWidgets/widgetUtilisateurs/reset-preferences')
            ->assertOk();
        $this->assertSame(0, WidgetUtilisateur::where('user_id', $formateur->id)->count());
    }

    public function test_html_renders_both_views_drag_and_drop_and_enforces_ownership_isolation(): void
    {
        app(WidgetService::class)->syncFromRegistry();

        $userA = $this->createWidgetUser(User::FORMATEUR);
        $userB = $this->createWidgetUser(User::FORMATEUR);

        $html = $this->actingAs($userA)
            ->get('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-gapp-drag-item', $html);
        $this->assertStringContainsString('dragStartOrdre', $html);
        $this->assertStringContainsString('dropOrdre', $html);
        $this->assertStringContainsString('save-preference', $html);
        $this->assertStringContainsString('reset-preferences', $html);

        $widget = Widget::whereHas('roles', fn ($q) => $q->where('name', User::FORMATEUR))->firstOrFail();
        $prefA = app(WidgetUtilisateurService::class)->savePreference($userA, $widget->id, ['visible' => false]);

        $this->actingAs($userB)
            ->putJson("/admin/PkgWidgets/widgetUtilisateurs/{$prefA->id}", [
                'ordre' => 2,
                'user_id' => $userA->id,
                'widget_id' => $widget->id,
                'titre' => 'Hack',
                'visible' => true,
            ])
            ->assertStatus(403);

        $this->actingAs($userB)
            ->deleteJson("/admin/PkgWidgets/widgetUtilisateurs/{$prefA->id}")
            ->assertStatus(403);

        // Compatibilité V1->V3 (ex. BaseUserController) : prepareDataForIndexView fonctionne sur WidgetUtilisateurService
        $compat = app(WidgetUtilisateurService::class)->prepareDataForIndexView([]);
        $this->assertArrayHasKey('widgetUtilisateur_compact_value', $compat);
        $this->assertArrayHasKey('widgetUtilisateurs_initialData', $compat['widgetUtilisateur_compact_value']);
        $this->assertArrayHasKey('widgetUtilisateurs_initialMeta', $compat['widgetUtilisateur_compact_value']);
    }

    public function test_apprenants_en_blocage_widget_syncs_scopes_by_role_and_renders(): void
    {
        $admin = $this->createWidgetUser(Role::ADMIN_ROLE);
        $userFormateurA = $this->createWidgetUser(Role::FORMATEUR_ROLE);
        $userFormateurB = $this->createWidgetUser(Role::FORMATEUR_ROLE);

        // 1. Synchronisation depuis le code enregistre le widget avec Enum TABLE + SUIVI_TACHES + rôles admin/formateur
        $this->actingAs($admin)
            ->postJson('/admin/PkgWidgets/widgets/sync-from-code')
            ->assertOk();

        $widget = Widget::with('roles')->where('reference', 'ApprenantsEnBlocageWidget')->firstOrFail();
        $this->assertSame(WidgetTypeEnum::TABLE, $widget->type);
        $this->assertSame(WidgetSectionEnum::SUIVI_TACHES, $widget->section);
        $roleNames = $widget->roles->pluck('name')->all();
        $this->assertContains(Role::ADMIN_ROLE, $roleNames);
        $this->assertContains(Role::FORMATEUR_ROLE, $roleNames);

        // 2. Jeux de données : Formateur A (1 apprenant bloqué avec 2 tâches dont 1 récente + 1 apprenant en cours), Formateur B (1 apprenant en retard)
        $suffix = Str::lower(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FIL-' . $suffix,
            'nom' => 'Filiere ' . $suffix,
            'reference' => 'FIL-' . $suffix,
        ]);
        $colorDanger = SysColor::where('reference', 'danger')->first() ?? SysColor::create([
            'name' => 'Danger ' . $suffix,
            'hex' => '#dc3545',
            'reference' => 'CLR-D-' . $suffix,
        ]);

        $wfRemed = WorkflowTache::firstOrCreate(
            ['code' => 'EN_REMEDIATION'],
            ['ordre' => 91, 'titre' => 'En remédiation', 'sys_color_id' => $colorDanger->id, 'reference' => 'EN_REMEDIATION']
        );
        $wfLate = WorkflowTache::firstOrCreate(
            ['code' => 'LATE'],
            ['ordre' => 92, 'titre' => 'En retard', 'sys_color_id' => $colorDanger->id, 'reference' => 'LATE']
        );
        $wfInProgress = WorkflowTache::firstOrCreate(
            ['code' => 'IN_PROGRESS'],
            ['ordre' => 93, 'titre' => 'En cours', 'sys_color_id' => $colorDanger->id, 'reference' => 'IN_PROGRESS']
        );

        $formateurA = Formateur::create([
            'matricule' => 'MAT-FA-' . $suffix,
            'nom' => 'FormateurA',
            'prenom' => $suffix,
            'user_id' => $userFormateurA->id,
            'reference' => 'FA-' . $suffix,
        ]);
        $formateurB = Formateur::create([
            'matricule' => 'MAT-FB-' . $suffix,
            'nom' => 'FormateurB',
            'prenom' => $suffix,
            'user_id' => $userFormateurB->id,
            'reference' => 'FB-' . $suffix,
        ]);

        $groupeA = Groupe::create([
            'code' => 'GRP-A-' . $suffix,
            'nom' => 'Groupe A ' . $suffix,
            'annee_formation_id' => $annee->id,
            'reference' => 'GA-' . $suffix,
        ]);
        $groupeB = Groupe::create([
            'code' => 'GRP-B-' . $suffix,
            'nom' => 'Groupe B ' . $suffix,
            'annee_formation_id' => $annee->id,
            'reference' => 'GB-' . $suffix,
        ]);

        $createApprenant = static function (string $nom, string $tag, Groupe $groupe): Apprenant {
            $app = Apprenant::create([
                'nom' => $nom,
                'prenom' => $tag,
                'prenom_arab' => 'طالب',
                'nom_arab' => 'اختبار',
                'tele_num' => '0600000000',
                'matricule' => 'MAT-' . $tag,
                'sexe' => 'M',
                'actif' => true,
                'reference' => 'APP-' . $tag,
            ]);
            $groupe->apprenants()->attach($app->id);

            return $app;
        };

        $apprenantA = $createApprenant('BloqueA', 'a_' . $suffix, $groupeA);
        $apprenantOk = $createApprenant('NormalA', 'ok_' . $suffix, $groupeA);
        $apprenantB = $createApprenant('BloqueB', 'b_' . $suffix, $groupeB);

        $etatRemedA = EtatRealisationTache::create([
            'nom' => 'Blocage Remed ' . $suffix,
            'workflow_tache_id' => $wfRemed->id,
            'formateur_id' => $formateurA->id,
            'sys_color_id' => $colorDanger->id,
            'reference' => 'ERT-RA-' . $suffix,
        ]);
        $etatInProgA = EtatRealisationTache::create([
            'nom' => 'En cours ' . $suffix,
            'workflow_tache_id' => $wfInProgress->id,
            'formateur_id' => $formateurA->id,
            'sys_color_id' => $colorDanger->id,
            'reference' => 'ERT-IPA-' . $suffix,
        ]);
        $etatLateB = EtatRealisationTache::create([
            'nom' => 'Blocage Retard ' . $suffix,
            'workflow_tache_id' => $wfLate->id,
            'formateur_id' => $formateurB->id,
            'sys_color_id' => $colorDanger->id,
            'reference' => 'ERT-LB-' . $suffix,
        ]);

        $createRealisationTache = static function (
            Formateur $formateur,
            Groupe $groupe,
            Apprenant $apprenant,
            EtatRealisationTache $etat,
            string $titreTache,
            int $addMinutes
        ) use ($annee, $filiere): RealisationTache {
            $tag = Str::lower(Str::random(6));
            $projet = Projet::create([
                'titre' => 'Projet ' . $tag,
                'travail_a_faire' => 'Travail test',
                'critere_de_travail' => 'Critères test',
                'nombre_jour' => 5,
                'formateur_id' => $formateur->id,
                'groupe_id' => $groupe->id,
                'filiere_id' => $filiere->id,
                'reference' => 'PRJ-' . $tag,
            ]);
            $affectation = AffectationProjet::create([
                'date_debut' => '2026-12-01',
                'annee_formation_id' => $annee->id,
                'groupe_id' => $groupe->id,
                'projet_id' => $projet->id,
                'reference' => 'AFF-' . $tag,
            ]);
            $rp = RealisationProjet::create([
                'date_debut' => '2026-12-01',
                'affectation_projet_id' => $affectation->id,
                'apprenant_id' => $apprenant->id,
                'reference' => 'RP-' . $tag,
            ]);
            $tache = Tache::create([
                'titre' => $titreTache,
                'projet_id' => $projet->id,
                'reference' => 'TCH-' . $tag,
            ]);
            $ta = TacheAffectation::create([
                'tache_id' => $tache->id,
                'affectation_projet_id' => $affectation->id,
                'reference' => 'TA-' . $tag,
            ]);
            $rt = RealisationTache::create([
                'tache_id' => $tache->id,
                'tache_affectation_id' => $ta->id,
                'realisation_projet_id' => $rp->id,
                'etat_realisation_tache_id' => $etat->id,
                'reference' => 'RT-' . $tag,
            ]);
            $rt->timestamps = false;
            $rt->updated_at = now()->addMinutes($addMinutes);
            $rt->save();

            return $rt;
        };

        $createRealisationTache($formateurA, $groupeA, $apprenantA, $etatRemedA, 'Ancienne bloquee ' . $suffix, 1);
        $createRealisationTache($formateurA, $groupeA, $apprenantA, $etatRemedA, 'Nouvelle bloquee ' . $suffix, 2);
        $createRealisationTache($formateurA, $groupeA, $apprenantOk, $etatInProgA, 'Tache normale ' . $suffix, 2);
        $createRealisationTache($formateurB, $groupeB, $apprenantB, $etatLateB, 'Retard B ' . $suffix, 3);

        // 3. Formateur A ne voit que son apprenant bloqué (dédupliqué sur la tâche la plus récente, sans colonne Groupe)
        $handler = WidgetRegistry::find('ApprenantsEnBlocageWidget');
        $this->assertNotNull($handler);

        $resolveMethod = new \ReflectionMethod($handler, 'resolve');
        $resolveMethod->setAccessible(true);

        $renderedA = $handler->render($widget, null, $userFormateurA);
        $this->assertSame('table', $renderedA['type']);
        $this->assertStringContainsString((string) $apprenantA, $renderedA['html']);

        $payloadA = $resolveMethod->invoke($handler, $userFormateurA, null);
        $this->assertSame(1, $payloadA['count']);
        $this->assertSame(['Apprenant', 'Tâche', 'État', 'Depuis'], $payloadA['columns']);
        $this->assertCount(1, $payloadA['rows']);
        $this->assertSame((string) $apprenantA, $payloadA['rows'][0][0]);
        $this->assertSame('Nouvelle bloquee ' . $suffix, $payloadA['rows'][0][1]);
        $this->assertSame('badge', $payloadA['rows'][0][2]['type']);
        $this->assertSame($etatRemedA->nom, $payloadA['rows'][0][2]['value']);

        $htmlA = $this->actingAs($userFormateurA)
            ->get('/admin/PkgWidgets/widgetUtilisateurs?view=widgets')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Apprenants en blocage', $htmlA);
        $this->assertStringContainsString((string) $apprenantA, $htmlA);
        $this->assertStringContainsString('Nouvelle bloquee ' . $suffix, $htmlA);
        $this->assertStringNotContainsString('Ancienne bloquee ' . $suffix, $htmlA);
        $this->assertStringNotContainsString((string) $apprenantOk, $htmlA);
        $this->assertStringNotContainsString((string) $apprenantB, $htmlA);

        // 4. Admin voit la colonne Groupe et les apprenants bloqués des deux formateurs (sans l'apprenant non bloqué)
        $renderedAdmin = $handler->render($widget, null, $admin);
        $this->assertSame('table', $renderedAdmin['type']);
        $this->assertStringContainsString($groupeA->code, $renderedAdmin['html']);
        $this->assertStringContainsString($groupeB->code, $renderedAdmin['html']);

        $payloadAdmin = $resolveMethod->invoke($handler, $admin, null);
        $this->assertSame(['Apprenant', 'Groupe', 'Tâche', 'État', 'Depuis'], $payloadAdmin['columns']);
        $this->assertGreaterThanOrEqual(2, $payloadAdmin['count']);
        $adminRowsByName = collect($payloadAdmin['rows'])->keyBy(0);
        $this->assertTrue($adminRowsByName->has((string) $apprenantA));
        $this->assertTrue($adminRowsByName->has((string) $apprenantB));
        $this->assertFalse($adminRowsByName->has((string) $apprenantOk));
        $this->assertSame($groupeA->code, $adminRowsByName[(string) $apprenantA][1]);
        $this->assertSame($groupeB->code, $adminRowsByName[(string) $apprenantB][1]);
    }

    public function test_vue_table_renders_bulk_checkboxes_and_supports_lazy_bulk_update_and_delete(): void
    {
        app(WidgetService::class)->syncFromRegistry();

        $formateur = $this->createWidgetUser(User::FORMATEUR);
        $widgets = Widget::whereHas('roles', fn ($q) => $q->where('name', User::FORMATEUR))->take(2)->get();
        $this->assertCount(2, $widgets);

        $html = $this->actingAs($formateur)
            ->get('/admin/PkgWidgets/widgetUtilisateurs?view_type=table')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('class="check-all"', $html);
        $this->assertStringContainsString('class="row-checkbox"', $html);
        $this->assertStringContainsString(':value="item.id || (-1 * item.widget_id)"', $html);

        // Édition en masse sur une ligne déjà personnalisée (id > 0) + une ligne paresseuse (id null -> -widget_id)
        $pref1 = app(WidgetUtilisateurService::class)->savePreference($formateur, $widgets[0]->id, ['visible' => true]);

        $this->actingAs($formateur)
            ->postJson(route('widgetUtilisateurs.bulkUpdate'), [
                'widgetUtilisateur_ids' => [$pref1->id, -1 * $widgets[1]->id],
                'fields_modifiables' => ['visible'],
                'visible' => false,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertFalse((bool) $pref1->fresh()->visible);
        $pref2 = WidgetUtilisateur::where('user_id', $formateur->id)->where('widget_id', $widgets[1]->id)->first();
        $this->assertNotNull($pref2);
        $this->assertFalse((bool) $pref2->visible);

        // Suppression en masse (tolère ID positif + ID négatif paresseux)
        $this->actingAs($formateur)
            ->postJson(route('widgetUtilisateurs.bulkDelete'), [
                'ids' => [$pref1->id, -1 * $widgets[1]->id],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNull(WidgetUtilisateur::find($pref1->id));
        $this->assertNotNull(WidgetUtilisateur::find($pref2->id));

        // Stats par section exposées et filtrables sur Index (WidgetUtilisateur + Widget)
        $jsonStats = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk()
            ->json('stats');
        $sectionCodes = collect($jsonStats)->pluck('code')->all();
        $this->assertContains('section_suivi_taches', $sectionCodes);

        $widgetStats = app(WidgetService::class)->getIndexStats();
        $widgetSectionCodes = collect($widgetStats)->pluck('code')->all();
        $this->assertContains('section_suivi_taches', $widgetSectionCodes);

        // Formulaire Widget affiche le champ reference
        $widgetHtml = $this->actingAs($formateur)
            ->get('/admin/PkgWidgets/widgets')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('name="reference"', $widgetHtml);
        $this->assertStringContainsString('Clé handler', $widgetHtml);
    }

    public function test_auto_refresh_interval_and_version_short_circuit(): void
    {
        app(WidgetService::class)->syncFromRegistry();

        $formateur = $this->createWidgetUser(User::FORMATEUR);
        $widgetService = app(WidgetService::class);
        $wuService = app(WidgetUtilisateurService::class);

        // 1. Défaut Base3Service = 30000 ms ; surcharge WidgetUtilisateurService = 3000 ms
        $this->assertSame(30000, $widgetService->getTableRefreshInterval());
        $this->assertSame(3000, $wuService->getTableRefreshInterval());

        // 2. Premier appel JSON retourne refreshInterval + version + data complète
        $first = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk()
            ->assertJsonPath('refreshInterval', 3000);

        $version1 = $first->json('version');
        $this->assertNotEmpty($version1);
        $this->assertNotEmpty($first->json('data'));

        // 3. Appel avec _known_version identique court-circuite (unchanged: true, sans recalculer data)
        $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?_known_version=' . urlencode($version1))
            ->assertOk()
            ->assertJsonPath('unchanged', true)
            ->assertJsonPath('version', $version1)
            ->assertJsonMissingPath('data');

        // 4. Après modification d'une préférence, _known_version obsolète renvoie les nouvelles données
        $firstWidgetId = (int) $first->json('data.0.widget_id');
        $wuService->savePreference($formateur, $firstWidgetId, ['visible' => false]);

        $afterChange = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?_known_version=' . urlencode($version1))
            ->assertOk();

        $this->assertNotSame($version1, $afterChange->json('version'));
        $this->assertNull($afterChange->json('unchanged'));
        $this->assertNotEmpty($afterChange->json('data'));

        // 5. Même court-circuit vérifié sur CrudController standard (PkgWidgets::Widget -> 30s)
        $widgetsRes = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgets')
            ->assertOk()
            ->assertJsonPath('refreshInterval', 30000);
        $widgetVersion = $widgetsRes->json('version');
        $this->assertNotEmpty($widgetVersion);

        $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgets?_known_version=' . urlencode($widgetVersion))
            ->assertOk()
            ->assertJsonPath('unchanged', true);
    }
}
