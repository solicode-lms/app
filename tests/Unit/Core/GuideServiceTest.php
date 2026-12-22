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

    public function test_resolve_context_for_route_follows_active_role_and_route(): void
    {
        $uid = Str::upper(Str::random(6));

        $formateur = $this->makeUser('FRM-' . $uid, [Role::FORMATEUR_ROLE]);
        $this->assertSame(
            ['guide' => 'formateur', 'anchor' => 'affectation-projet-groupe'],
            $this->guideService->resolveContextForRoute($formateur, 'projets.index')
        );
        $this->assertSame(
            ['guide' => 'formateur', 'anchor' => 'affectation-projet-groupe'],
            $this->guideService->resolveContextForRoute($formateur, 'affectationProjets.index')
        );
        $this->assertSame(
            ['guide' => 'formateur', 'anchor' => 'regle-non-valide-tutoriel'],
            $this->guideService->resolveContextForRoute($formateur, 'realisationTaches.index')
        );
        $this->assertSame(
            ['guide' => 'formateur', 'anchor' => 'suivi-accompagnement-vs-besoin-aide'],
            $this->guideService->resolveContextForRoute($formateur, 'widgetUtilisateurs.index')
        );

        $apprenant = $this->makeUser('APP-' . $uid, [Role::APPRENANT_ROLE]);
        $this->assertSame(
            ['guide' => 'apprenant', 'anchor' => 'demarrage-et-absence'],
            $this->guideService->resolveContextForRoute($apprenant, 'realisationTaches.index')
        );
        $this->assertSame(
            ['guide' => 'apprenant', 'anchor' => 'besoin-aide-libre'],
            $this->guideService->resolveContextForRoute($apprenant, 'widgetUtilisateurs.index')
        );

        $surveillant = $this->makeUser('SG-' . $uid, [Role::SURVEILLANT_GENERAL_ROLE]);
        $this->assertSame(
            ['guide' => 'surveillant-general', 'anchor' => 'assiduite-et-seances'],
            $this->guideService->resolveContextForRoute($surveillant, 'seanceFormations.index')
        );
        $this->assertSame(
            ['guide' => 'surveillant-general', 'anchor' => 'assiduite-et-seances'],
            $this->guideService->resolveContextForRoute($surveillant, 'presences.index')
        );

        $adminFormateur = $this->makeUser('AF-' . $uid, [Role::ADMIN_FORMATEUR_ROLE]);
        $this->assertSame(
            ['guide' => 'admin-formateur', 'anchor' => 'referentiel-et-import'],
            $this->guideService->resolveContextForRoute($adminFormateur, 'projets.index')
        );

        $chercheur = $this->makeUser('CHR-' . $uid, [Role::CHERCHEUR_ROLE]);
        $this->assertSame(
            ['guide' => 'chercheur', 'anchor' => 'indicateurs-recherche-action'],
            $this->guideService->resolveContextForRoute($chercheur, 'widgetUtilisateurs.index')
        );

        $admin = $this->makeUser('ADM-' . $uid, [Role::ADMIN_ROLE]);
        $this->assertSame(
            ['guide' => 'admin', 'anchor' => 'pilotage-audit-pv'],
            $this->guideService->resolveContextForRoute($admin, 'widgetUtilisateurs.index')
        );

        // Utilisateur multi-rôles isolé sur formateur via ActiveRoleService
        $multiUser = $this->makeUser('MUL-' . $uid, [Role::ADMIN_FORMATEUR_ROLE, Role::FORMATEUR_ROLE]);
        Auth::login($multiUser);
        $this->activeRoleService->setActiveRole($multiUser, Role::FORMATEUR_ROLE);

        $this->assertTrue($this->guideService->canAccessGuide($multiUser, 'formateur'));
        $this->assertFalse($this->guideService->canAccessGuide($multiUser, 'admin-formateur'));
        $this->assertSame(
            ['guide' => 'formateur', 'anchor' => 'affectation-projet-groupe'],
            $this->guideService->resolveContextForRoute($multiUser, 'projets.index')
        );
    }

    public function test_all_six_published_guide_files_exist_with_expected_anchors_and_no_dead_links(): void
    {
        $uid = Str::upper(Str::random(6));
        $admin = $this->makeUser('ALL-' . $uid, [Role::ADMIN_ROLE]);

        $expectedAnchorsBySlug = [
            'formateur' => [
                'affectation-projet-groupe',
                'suivi-accompagnement-vs-besoin-aide',
                'validation-pairs-n1',
                'regle-non-valide-tutoriel',
                'usage-ethique-engagement',
            ],
            'apprenant' => [
                'demarrage-et-absence',
                'prompts-ia-tutoriels',
                'besoin-aide-libre',
                'live-coding-n1',
                'live-coding-n2-et-n3',
            ],
            'admin-formateur' => [
                'referentiel-et-import',
                'methode-anti-trous',
                'sessions-indicatives-n2',
                'retours-terrain-ua',
            ],
            'surveillant-general' => [
                'import-konosys-groupes',
                'assiduite-et-seances',
                'cloture-seances-oubliees',
                'liaison-api-centre',
            ],
            'chercheur' => [
                'acces-analytique-chercheur',
                'indicateurs-recherche-action',
                'ethique-et-donnees-manquantes',
            ],
            'admin' => [
                'pilotage-macro-filiere-ua',
                'pilotage-audit-pv',
                'gestion-acces-menus',
                'consultation-guides',
            ],
        ];

        $this->assertCount(6, GuideService::AVAILABLE_GUIDES);

        foreach ($expectedAnchorsBySlug as $slug => $expectedAnchors) {
            $meta = GuideService::AVAILABLE_GUIDES[$slug];
            $path = resource_path('guides/' . $meta['file']);

            $this->assertTrue(File::exists($path), "Le fichier guide {$meta['file']} est manquant.");
            $rawContent = File::get($path);
            $this->assertStringNotContainsString('../../../data-analyse', $rawContent);

            $rendered = $this->guideService->renderGuide($admin, $slug);
            $this->assertSame($slug, $rendered['slug']);
            $this->assertNotEmpty($rendered['toc']);

            foreach ($expectedAnchors as $anchor) {
                $this->assertContains($anchor, $rendered['anchors'], "Ancre #{$anchor} absente de {$meta['file']}.");
                $this->assertStringContainsString('id="' . $anchor . '"', $rendered['html']);
            }
        }
    }
}
