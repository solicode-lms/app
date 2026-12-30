<?php

namespace Tests\Unit\Core;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\GuideService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use ReflectionMethod;
use Tests\TestCase;

class GuideServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected GuideService $guideService;
    protected ActiveRoleService $activeRoleService;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('user_package_parametres') || !Schema::hasTable('roles')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('user_package_parametres') || !Schema::hasTable('roles')) {
            $this->markTestSkipped('Base de test non migrée pour Core / PkgAutorisation.');
        }

        $this->activeRoleService = app(ActiveRoleService::class);
        $this->activeRoleService->clearCache();
        $this->guideService = app(GuideService::class);
    }

    private function makeUser(string $suffix, array $roleNames): User
    {
        $user = User::create([
            'name' => 'Guide Unit ' . $suffix,
            'email' => 'guide-unit-' . strtolower($suffix) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-GU-' . $suffix,
            'must_change_password' => false,
        ]);

        foreach ($roleNames as $roleName) {
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
                ['reference' => $roleName]
            );
            $user->assignRole($role);
        }

        return $user->fresh('roles');
    }

    public function test_parse_markdown_with_anchors_handles_backticks_bold_and_code_blocks(): void
    {
        $markdown = implode("\n", [
            '# Guide Utilisateur : **Démo**',
            '',
            '## Étape 1 — Suivi `Code` **Gras** {#mon-ancre-principale}',
            '',
            '- Élément de liste',
            '',
            '### Sous-section `API` {#sous-section-api}',
            '',
            '```markdown',
            '## Titre dans bloc de code {#ancre-ignoree}',
            '```',
        ]);

        $method = new ReflectionMethod(GuideService::class, 'parseMarkdownWithAnchors');
        $method->setAccessible(true);
        $parsed = $method->invoke($this->guideService, $markdown);

        $this->assertStringNotContainsString('{#mon-ancre-principale}', $parsed['html']);
        $this->assertStringNotContainsString('{#sous-section-api}', $parsed['html']);
        $this->assertStringContainsString('<h2 id="mon-ancre-principale">Étape 1 — Suivi <code>Code</code> <strong>Gras</strong></h2>', $parsed['html']);
        $this->assertStringContainsString('<h3 id="sous-section-api">Sous-section <code>API</code></h3>', $parsed['html']);

        $this->assertSame([
            ['id' => 'mon-ancre-principale', 'title' => 'Étape 1 — Suivi Code Gras', 'level' => 2],
            ['id' => 'sous-section-api', 'title' => 'Sous-section API', 'level' => 3],
        ], $parsed['toc']);
        $this->assertSame(['mon-ancre-principale', 'sous-section-api'], $parsed['anchors']);
        $this->assertNotContains('ancre-ignoree', $parsed['anchors']);
    }

    public function test_parse_markdown_strips_unsafe_html_and_javascript_links(): void
    {
        $markdown = implode("\n\n", [
            '## Sécurité {#secu-xss}',
            '<script>alert("xss")</script>',
            '<img src="x" onerror="alert(1)">',
            '[Lien dangereux](javascript:alert(1))',
            '[Lien sûr](https://example.org/docs)',
        ]);

        $method = new ReflectionMethod(GuideService::class, 'parseMarkdownWithAnchors');
        $method->setAccessible(true);
        $parsed = $method->invoke($this->guideService, $markdown);

        $this->assertStringNotContainsString('<script', $parsed['html']);
        $this->assertStringNotContainsString('onerror=', $parsed['html']);
        $this->assertStringNotContainsString('javascript:', $parsed['html']);
        $this->assertStringContainsString('https://example.org/docs', $parsed['html']);
    }

    public function test_load_guide_steps_and_render_guide_across_all_seven_guides_and_33_files(): void
    {
        $uid = Str::upper(Str::random(6));
        $admin = $this->makeUser('ALL-' . $uid, [Role::RESPONSABLE_FORMATION_ROLE]);

        $expectedFilesBySlug = [
            'formateur' => [
                '01-preparation-seances-et-referentiel.md',
                '02-affectation-projet-groupe.md',
                '03-ouverture-seance-et-presences.md',
                '04-suivi-accompagnement-vs-besoin-aide.md',
                '05-regle-non-valide-tutoriel.md',
                '06-validation-pairs-n1.md',
                '07-usage-ethique-engagement.md',
                '08-evaluation-n2-n3-et-competences.md',
            ],
            'apprenant' => [
                '01-demarrage-et-absence.md',
                '02-prompts-ia-tutoriels.md',
                '03-besoin-aide-libre.md',
                '04-live-coding-n1.md',
                '05-live-coding-n2-et-n3.md',
                '06-progression-et-profil.md',
            ],
            'admin-formateur' => [
                '01-methode-anti-trous.md',
                '02-referentiel-et-import.md',
                '03-sessions-indicatives-n2.md',
                '04-retours-terrain-ua.md',
            ],
            'surveillant-general' => [
                '01-import-konosys-groupes.md',
                '02-assiduite-et-seances.md',
                '03-cloture-seances-oubliees.md',
                '04-liaison-api-centre.md',
            ],
            'chercheur' => [
                '01-acces-analytique-chercheur.md',
                '02-filtrage-recherche-action.md',
                '03-indicateurs-recherche-action.md',
                '04-ethique-et-donnees-manquantes.md',
            ],
            'admin' => [
                '01-gestion-acces-menus.md',
                '02-pilotage-macro-filiere-ua.md',
                '03-pilotage-audit-pv.md',
                '04-consultation-guides.md',
                '05-gestion-menus.md',
            ],
            'evaluateur' => [
                '01-consultation-realisations-projets.md',
                '02-evaluation-grilles-soutenance.md',
            ],
        ];

        $this->assertCount(7, GuideService::AVAILABLE_GUIDES);
        $totalStepFiles = 0;

        foreach ($expectedFilesBySlug as $slug => $files) {
            $dir = resource_path('guides/' . GuideService::AVAILABLE_GUIDES[$slug]['directory']);
            $this->assertTrue(File::isDirectory($dir), "Dossier manquant : {$dir}");

            foreach ($files as $filename) {
                $filePath = $dir . DIRECTORY_SEPARATOR . $filename;
                $this->assertTrue(File::exists($filePath), "Fichier d'étape manquant : {$filePath}");
                $raw = File::get($filePath);
                $this->assertFalse(str_starts_with($raw, "\xEF\xBB\xBF"), "BOM UTF-8 détecté sur {$filename}");
                $this->assertStringNotContainsString('../../../data-analyse', $raw);
                $totalStepFiles++;
            }

            $steps = $this->guideService->loadGuideSteps($slug);
            $this->assertCount(count($files), $steps);

            foreach ($steps as $index => $step) {
                $expectedOrder = $index + 1;
                $this->assertSame($expectedOrder, $step['order']);
                $this->assertNotEmpty($step['slug']);
                $this->assertNotEmpty($step['anchor']);
                $this->assertNotEmpty($step['title']);
                $this->assertNotEmpty($step['toc']);
                $this->assertSame($expectedOrder, $step['toc'][0]['stepOrder']);
                $this->assertSame($step['slug'], $step['toc'][0]['stepSlug']);
            }

            $rendered = $this->guideService->renderGuide($admin, $slug);
            $this->assertSame($slug, $rendered['slug']);
            $this->assertCount(count($files), $rendered['steps']);
            $this->assertNotEmpty($rendered['toc']);

            foreach ($rendered['steps'] as $step) {
                $this->assertArrayHasKey('imageUrl', $step);
                $this->assertArrayHasKey('imageAlt', $step);
                $this->assertSame($step['title'], $step['imageAlt']);
                if ($slug === 'formateur' && $step['order'] <= 4) {
                    $this->assertNotNull($step['imageUrl'], "Illustration pilote manquante pour formateur étape {$step['order']}");
                    $this->assertStringContainsString('/images/guides/formateur/', (string) $step['imageUrl']);
                }
                $this->assertStringContainsString('<section class="solilms-guide-step" id="step-' . $step['slug'] . '"', $rendered['html']);
                $this->assertStringContainsString('data-step-order="' . $step['order'] . '"', $rendered['html']);
                $this->assertStringContainsString('id="' . $step['anchor'] . '"', $rendered['html']);
            }
        }

        $this->assertSame(33, $totalStepFiles);
    }

    public function test_all_guides_are_strictly_non_technical(): void
    {
        $bannedExactTerms = [
            'MenuRegistry',
            'is_active',
            'is_custom',
            'parent_id',
            'role_id',
            'route_params',
            'must_change_password',
            'est_cloturee',
            'FeatureDomain',
            'PkgWidgets',
            'PkgApprenants',
            'role_widget',
            'masse_horaire',
            'BordereauxOfficiel',
            'SeanceFormation',
            'SessionFormation',
            'AlignementUa',
            'MobilisationUa',
            'EquipeProjet',
            'RealisationProjet',
            'EvaluationRealisationTache',
            'EvaluationRealisationProjet',
            'EtatEvaluationProjet',
            'NOT_VALIDATED',
            'BESOIN_AIDE',
            'Markdown',
            'FontAwesome',
            'IND-10',
            'W-01',
            'W-02',
            'W-03',
            'W-04',
            'base de données',
            'table historique',
            'autoformation-n1',
            'autoformation-n2',
            'autoformation-n3',
        ];

        $bannedWordPatterns = [
            '/\bCRUD\b/i',
            '/\bFIFO\b/i',
            '/\bAPI\b/i',
            '/\bCSV\b/i',
            '/\bJSON\b/i',
            '/\broot\b/i',
            '/\bgapp\b/i',
        ];

        $totalChecked = 0;

        foreach (GuideService::AVAILABLE_GUIDES as $slug => $meta) {
            $files = File::glob(resource_path('guides/' . $meta['directory'] . '/*.md'));
            $this->assertNotEmpty($files, "Aucun fichier trouvé pour le guide {$slug}.");

            foreach ($files as $filePath) {
                $rawContent = File::get($filePath);
                $content = (string) preg_replace('/\{#[a-z0-9-]+\}/i', '', $rawContent);
                $basename = $meta['directory'] . '/' . basename($filePath);
                $totalChecked++;

                foreach ($bannedExactTerms as $term) {
                    $this->assertStringNotContainsStringIgnoringCase(
                        $term,
                        $content,
                        "Le terme technique '{$term}' ne doit pas apparaître dans {$basename}."
                    );
                }

                foreach ($bannedWordPatterns as $pattern) {
                    $this->assertDoesNotMatchRegularExpression(
                        $pattern,
                        $content,
                        "Le terme technique '{$pattern}' ne doit pas apparaître dans {$basename}."
                    );
                }
            }
        }

        $this->assertSame(33, $totalChecked);
    }

    public function test_all_mapped_anchors_exist_in_target_guides(): void
    {
        $reflection = new \ReflectionClass(GuideService::class);
        $routeMap = $reflection->getConstant('ROUTE_ANCHOR_MAP');
        $packageMap = $reflection->getConstant('PACKAGE_ANCHOR_MAP');

        $uid = Str::upper(Str::random(6));
        $admin = $this->makeUser('ANC-' . $uid, [Role::RESPONSABLE_FORMATION_ROLE]);

        foreach ([$routeMap, $packageMap] as $map) {
            foreach ($map as $slug => $entries) {
                $rendered = $this->guideService->renderGuide($admin, $slug);
                foreach ($entries as $key => $anchor) {
                    $this->assertContains(
                        $anchor,
                        $rendered['anchors'],
                        "Ancre '{$anchor}' (mappée depuis '{$key}') introuvable dans le guide '{$slug}'."
                    );
                }
            }
        }
    }

    public function test_resolve_context_for_route_covers_seven_roles_multi_role_priority_and_subcontexts(): void
    {
        $uid = Str::upper(Str::random(6));

        // 1. Les 7 rôles mono-rôle
        $formateur = $this->makeUser('FRM-' . $uid, [Role::FORMATEUR_ROLE]);
        $ctxFormateur = $this->guideService->resolveContextForRoute($formateur, 'projets.index');
        $this->assertSame('formateur', $ctxFormateur['guide']);
        $this->assertSame('affectation-projet-groupe', $ctxFormateur['anchor']);
        $this->assertSame('affectation-projet-groupe', $ctxFormateur['stepSlug']);

        $ctxFormateurLivrables = $this->guideService->resolveContextForRoute($formateur, 'livrablesRealisation.index');
        $this->assertSame('formateur', $ctxFormateurLivrables['guide']);
        $this->assertSame('affectation-projet-groupe', $ctxFormateurLivrables['anchor']);

        $ctxFormateurDashboardConfig = $this->guideService->resolveContextForRoute($formateur, 'widgetUtilisateurs.groupeDashboard.index');
        $this->assertSame('formateur', $ctxFormateurDashboardConfig['guide']);
        $this->assertSame('usage-ethique-engagement', $ctxFormateurDashboardConfig['anchor']);

        $apprenant = $this->makeUser('APP-' . $uid, [Role::APPRENANT_ROLE]);
        $ctxApprenant = $this->guideService->resolveContextForRoute($apprenant, 'realisationTaches.index');
        $this->assertSame('apprenant', $ctxApprenant['guide']);
        $this->assertSame('demarrage-et-absence', $ctxApprenant['anchor']);

        $surveillant = $this->makeUser('SG-' . $uid, [Role::SURVEILLANT_GENERAL_ROLE]);
        $ctxSurveillant = $this->guideService->resolveContextForRoute($surveillant, 'seanceFormations.index');
        $this->assertSame('surveillant-general', $ctxSurveillant['guide']);
        $this->assertSame('assiduite-et-seances', $ctxSurveillant['anchor']);

        $adminFormateur = $this->makeUser('AF-' . $uid, [Role::ADMIN_FORMATEUR_ROLE]);
        $ctxAdminForm = $this->guideService->resolveContextForRoute($adminFormateur, 'projets.index');
        $this->assertSame('admin-formateur', $ctxAdminForm['guide']);
        $this->assertSame('referentiel-et-import', $ctxAdminForm['anchor']);

        $chercheur = $this->makeUser('CHR-' . $uid, [Role::CHERCHEUR_ROLE]);
        $ctxChercheur = $this->guideService->resolveContextForRoute($chercheur, 'widgetUtilisateurs.index');
        $this->assertSame('chercheur', $ctxChercheur['guide']);
        $this->assertSame('indicateurs-recherche-action', $ctxChercheur['anchor']);

        $evaluateur = $this->makeUser('EVL-' . $uid, [Role::EVALUATEUR_ROLE]);
        $ctxEvaluateur = $this->guideService->resolveContextForRoute($evaluateur, 'evaluationRealisationProjets.index');
        $this->assertSame('evaluateur', $ctxEvaluateur['guide']);
        $this->assertSame('evaluation-consultation-projets', $ctxEvaluateur['anchor']);

        $admin = $this->makeUser('ADM-' . $uid, [Role::RESPONSABLE_FORMATION_ROLE]);
        $ctxAdminDash = $this->guideService->resolveContextForRoute($admin, 'widgetUtilisateurs.index');
        $this->assertSame('admin', $ctxAdminDash['guide']);
        $this->assertSame('pilotage-audit-pv', $ctxAdminDash['anchor']);

        // 2. Priorité écran en mode Admin / Tous mes rôles
        $ctxAdminTaches = $this->guideService->resolveContextForRoute($admin, 'realisationTaches.index');
        $this->assertSame('formateur', $ctxAdminTaches['guide']);
        $this->assertSame('regle-non-valide-tutoriel', $ctxAdminTaches['anchor']);

        $ctxAdminSeances = $this->guideService->resolveContextForRoute($admin, 'seanceFormations.index');
        $this->assertSame('surveillant-general', $ctxAdminSeances['guide']);
        $this->assertSame('assiduite-et-seances', $ctxAdminSeances['anchor']);

        $ctxAdminMenus = $this->guideService->resolveContextForRoute($admin, 'menuItems.index');
        $this->assertSame('admin', $ctxAdminMenus['guide']);
        $this->assertSame('gestion-menus', $ctxAdminMenus['anchor']);
        $this->assertSame('gestion-menus', $ctxAdminMenus['stepSlug']);

        // 3. Isolation multi-rôles via ActiveRoleService
        $multiUser = $this->makeUser('MUL-' . $uid, [Role::ADMIN_FORMATEUR_ROLE, Role::FORMATEUR_ROLE]);
        Auth::login($multiUser);
        $this->activeRoleService->setActiveRole($multiUser, Role::FORMATEUR_ROLE);

        $this->assertTrue($this->guideService->canAccessGuide($multiUser, 'formateur'));
        $this->assertFalse($this->guideService->canAccessGuide($multiUser, 'admin-formateur'));
        $ctxIsolated = $this->guideService->resolveContextForRoute($multiUser, 'projets.index');
        $this->assertSame('formateur', $ctxIsolated['guide']);
        $this->assertSame('affectation-projet-groupe', $ctxIsolated['anchor']);

        // 4. Sous-contextes dynamiques (Vue Tableau, Aperçu Apprenant, repli package, ancre widget explicite)
        $ctxTable = $this->guideService->resolveContextForRoute($formateur, 'widgetUtilisateurs.index', ['viewType' => 'table']);
        $this->assertSame('formateur', $ctxTable['guide']);
        $this->assertSame('personnaliser-tableau-bord', $ctxTable['anchor']);
        $this->assertSame('Tableau de bord — Personnalisation (Vue Tableau)', $ctxTable['contextLabel']);

        $ctxPreview = $this->guideService->resolveContextForRoute($formateur, 'widgetUtilisateurs.index', ['apprenant_id' => 42]);
        $this->assertSame('formateur', $ctxPreview['guide']);
        $this->assertSame('Aperçu Tableau de bord Apprenant', $ctxPreview['contextLabel']);

        $ctxPkgFallback = $this->guideService->resolveContextForRoute($surveillant, null, ['path' => 'admin/PkgAbsences/unknownScreen']);
        $this->assertSame('surveillant-general', $ctxPkgFallback['guide']);
        $this->assertSame('assiduite-et-seances', $ctxPkgFallback['anchor']);

        $ctxWidgetAnchor = $this->guideService->resolveContextForRoute($admin, 'widgetUtilisateurs.index', ['anchor' => 'validation-pairs-n1']);
        $this->assertSame('formateur', $ctxWidgetAnchor['guide']);
        $this->assertSame('validation-pairs-n1', $ctxWidgetAnchor['anchor']);
        $this->assertSame('validation-pairs-n1', $ctxWidgetAnchor['stepSlug']);
    }
}
