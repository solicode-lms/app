<?php

namespace Tests\Feature\PkgBlog;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Events\EntityLifecycleEvent;
use Modules\Core\Models\YamlRecord;
use Modules\Core\Services\YamlBase3Service;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgBlog\Models\Article;
use Modules\PkgBlog\Models\Categorie;
use Modules\PkgBlog\Services\ArticleService;
use Modules\PkgGapp\Services\CrudCustomizationAnalyzerService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;
use Tests\TestCase;

class CustomizationStrategyPhases2And3Test extends TestCase
{
    use DatabaseTransactions;

    private ?string $tempYamlPath = null;

    protected function setUpTraits()
    {
        try {
            if (!Schema::hasTable('users')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        } catch (\Throwable $e) {
            config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
            DB::purge('mysql');
        }

        return parent::setUpTraits();
    }

    protected function tearDown(): void
    {
        if ($this->tempYamlPath && is_file($this->tempYamlPath)) {
            @unlink($this->tempYamlPath);
        }
        parent::tearDown();
    }

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);

        $user = User::create([
            'name' => 'Root Phase23 ' . $uid,
            'email' => "root_p23_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => "root_p23_{$uid}",
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_activeui_field_registry_components_render_cleanly(): void
    {
        $root = $this->createRootUser();

        // 1. La page générée Article utilise <x-ui.field.*> sans échappement cassé (&#39;)
        $this->actingAs($root)
            ->get(route('articles.index'))
            ->assertOk()
            ->assertSee('id="article_titre"', false)
            ->assertSee('id="article_est_publie"', false)
            ->assertSee('id="article_date_publication"', false)
            ->assertDontSee('&#39;PkgBlog::article.titre&#39;', false);

        // 2. Rendu unitaire <x-ui.field.text> avec prefix, suffix, help et on-change
        $renderedText = Blade::render(
            '<x-ui.field.text id="f_slug" name="slug" type="url" :required="true" placeholder="Saisir" prefix="https://" suffix=".ma" help="Lien public" on-change="autoSlug" />'
        );
        $this->assertStringContainsString('https://', $renderedText);
        $this->assertStringContainsString('.ma', $renderedText);
        $this->assertStringContainsString('Lien public', $renderedText);
        $this->assertStringContainsString("triggerFieldHandler('autoSlug', 'slug', \$event.target.value)", $renderedText);
        $this->assertStringContainsString('type="url"', $renderedText);

        // 3. Rendu unitaire <x-ui.field.number> avec prefix/suffix/help
        $renderedNumber = Blade::render(
            '<x-ui.field.number id="f_note" name="note" step="0.5" prefix="Note" suffix="/20" help="Sur 20" on-change="recalcMoyenne" />'
        );
        $this->assertStringContainsString('step="0.5"', $renderedNumber);
        $this->assertStringContainsString('/20', $renderedNumber);
        $this->assertStringContainsString("triggerFieldHandler('recalcMoyenne', 'note', \$event.target.value)", $renderedNumber);
    }

    public function test_base3service_typed_lifecycle_hooks_named_handlers_and_opt_in_events(): void
    {
        Event::fake([EntityLifecycleEvent::class]);

        $cat = Categorie::create([
            'nom' => 'Cat Hooks ' . Str::random(5),
            'reference' => 'cat_hooks_' . Str::lower(Str::random(8)),
        ]);

        // Service enfant testant les 7 hooks typés + namedHandlers + opt-in events
        $makeService = function (bool $emitEvents) {
            return new class($emitEvents) extends ArticleService {
                public array $trace = [];
                public bool $applyScope = false;

                protected array $namedHandlers = [
                    'uppercase_title' => 'handleUppercaseTitle',
                ];

                public function __construct(bool $emitEvents)
                {
                    parent::__construct();
                    $this->emitLifecycleEvents = $emitEvents;
                }

                protected function beforeCreate(array &$data): void
                {
                    $this->trace[] = 'beforeCreate';
                    $data['titre'] = '[HOOK] ' . ($data['titre'] ?? '');
                }

                protected function afterCreate(Model $entity, array $data): void
                {
                    $this->trace[] = 'afterCreate:' . $entity->getKey();
                }

                protected function beforeUpdate(Model $entity, array &$data): void
                {
                    $this->trace[] = 'beforeUpdate:' . $entity->getKey();
                    if (isset($data['titre'])) {
                        $data['titre'] = trim((string) $data['titre']) . ' (v2)';
                    }
                }

                protected function afterUpdate(Model $entity, array $data): void
                {
                    $this->trace[] = 'afterUpdate:' . $entity->getKey();
                }

                protected function beforeDelete(Model $entity): void
                {
                    $this->trace[] = 'beforeDelete:' . $entity->getKey();
                }

                protected function afterDelete(Model $entity): void
                {
                    $this->trace[] = 'afterDelete:' . $entity->getKey();
                }

                protected function scopeIndexQuery(Builder $query, array $params): void
                {
                    if ($this->applyScope) {
                        $query->where('est_publie', true);
                    }
                }

                /** @param array<string, mixed> $computed */
                protected function handleUppercaseTitle(array $computed): array
                {
                    return ['titre' => Str::upper((string) ($computed['titre'] ?? ''))];
                }
            };
        };

        // 1. Par défaut ($emitLifecycleEvents = false) : hooks exécutés, zéro événement émis
        $silentSvc = $makeService(false);
        $created = $silentSvc->create([
            'titre' => 'Premier article',
            'contenu' => 'Texte',
            'est_publie' => true,
            'categorie_id' => $cat->id,
            'reference' => 'art_hook_1_' . Str::lower(Str::random(6)),
        ]);
        $this->assertSame('[HOOK] Premier article', $created->titre);

        $updated = $silentSvc->update($created->id, ['titre' => 'Article modifié']);
        $this->assertSame('Article modifié (v2)', $updated->titre);

        // scopeIndexQuery filtre bien paginateStateless
        $silentSvc->applyScope = true;
        $draft = Article::create([
            'titre' => 'Draft Hors Scope',
            'contenu' => '...',
            'est_publie' => false,
            'categorie_id' => $cat->id,
            'reference' => 'art_draft_' . Str::lower(Str::random(6)),
        ]);
        $pagedIds = collect($silentSvc->paginateStateless(['per_page' => 100])->items())->pluck('id')->all();
        $this->assertContains($created->id, $pagedIds);
        $this->assertNotContains($draft->id, $pagedIds);

        // Traitement nommé via dataCalcul(['__handler' => ...])
        $calc = $silentSvc->dataCalcul(['__handler' => 'uppercase_title', 'titre' => 'solilms']);
        $this->assertSame('SOLILMS', $calc['titre']);

        $silentSvc->destroy($created->id);

        $this->assertSame([
            'beforeCreate',
            'afterCreate:' . $created->id,
            'beforeUpdate:' . $created->id,
            'afterUpdate:' . $created->id,
            'beforeDelete:' . $created->id,
            'afterDelete:' . $created->id,
        ], $silentSvc->trace);
        Event::assertNotDispatched(EntityLifecycleEvent::class);

        // 2. Opt-in ($emitLifecycleEvents = true) : 3 événements normalisés émis (created, updated, deleted)
        $eventSvc = $makeService(true);
        $evItem = $eventSvc->create([
            'titre' => 'Event Article',
            'contenu' => 'Texte',
            'est_publie' => false,
            'categorie_id' => $cat->id,
            'reference' => 'art_hook_ev_' . Str::lower(Str::random(6)),
        ]);
        $eventSvc->update($evItem->id, ['titre' => 'Event Modifié']);
        $eventSvc->destroy($evItem->id);

        Event::assertDispatched(EntityLifecycleEvent::class, 3);
        Event::assertDispatched(EntityLifecycleEvent::class, fn (EntityLifecycleEvent $e) => $e->action === 'created' && $e->entityName === 'article');
        Event::assertDispatched(EntityLifecycleEvent::class, fn (EntityLifecycleEvent $e) => $e->action === 'updated' && $e->entityName === 'article');
        Event::assertDispatched(EntityLifecycleEvent::class, fn (EntityLifecycleEvent $e) => $e->action === 'deleted' && $e->entityName === 'article');
    }

    public function test_yaml_base3service_lifecycle_hooks_named_handlers_and_events(): void
    {
        Event::fake([EntityLifecycleEvent::class]);

        $this->tempYamlPath = storage_path('framework/testing/yaml_hooks_' . Str::lower(Str::random(6)) . '.yaml');
        $yamlPath = $this->tempYamlPath;

        $svc = new class($yamlPath) extends YamlBase3Service {
            public array $trace = [];
            protected bool $emitLifecycleEvents = true;
            protected array $namedHandlers = ['slugify' => 'handleSlugify'];

            public function __construct(string $path)
            {
                parent::__construct();
                $this->storageFile = $path;
                $this->modelName = 'demoTag';
                $this->moduleName = 'PkgBlog';
                $this->labelAttribute = 'nom';
                $this->yamlFields = ['nom', 'slug'];
            }

            protected function beforeCreate(array &$data): void
            {
                $this->trace[] = 'beforeCreate';
                $data['nom'] = trim((string) ($data['nom'] ?? ''));
            }

            protected function afterCreate(YamlRecord $entity, array $data): void
            {
                $this->trace[] = 'afterCreate:' . $entity->getKey();
            }

            protected function beforeUpdate(YamlRecord $entity, array &$data): void
            {
                $this->trace[] = 'beforeUpdate:' . $entity->getKey();
            }

            protected function afterUpdate(YamlRecord $entity, array $data): void
            {
                $this->trace[] = 'afterUpdate:' . $entity->getKey();
            }

            protected function beforeDelete(YamlRecord $entity): void
            {
                $this->trace[] = 'beforeDelete:' . $entity->getKey();
            }

            protected function afterDelete(YamlRecord $entity): void
            {
                $this->trace[] = 'afterDelete:' . $entity->getKey();
            }

            protected function handleSlugify(array $data): array
            {
                return ['slug' => Str::slug((string) ($data['nom'] ?? ''))];
            }
        };

        $rec = $svc->create(['nom' => '  Laravel  ']);
        $this->assertSame('Laravel', $rec['nom']);

        $upd = $svc->update($rec->getKey(), ['nom' => 'Alpine']);
        $this->assertSame('Alpine', $upd['nom']);

        $calc = $svc->dataCalcul(['__handler' => 'slugify', 'nom' => 'Active UI']);
        $this->assertSame('active-ui', $calc['slug']);

        $this->assertTrue($svc->destroy($rec->getKey()));
        $this->assertSame([
            'beforeCreate',
            'afterCreate:1',
            'beforeUpdate:1',
            'afterUpdate:1',
            'beforeDelete:1',
            'afterDelete:1',
        ], $svc->trace);
        Event::assertDispatched(EntityLifecycleEvent::class, 3);
    }

    public function test_article_prototype_showcases_phases_1_2_3_end_to_end(): void
    {
        Event::fake([EntityLifecycleEvent::class]);
        $root = $this->createRootUser();
        $cat = Categorie::create([
            'nom' => 'Cat Proto ' . Str::random(5),
            'reference' => 'cat_proto_' . Str::lower(Str::random(6)),
        ]);

        // 1. Page HTML Article rend le custom_block, le slot show_bottom, les aides et on_change
        $this->actingAs($root)
            ->get(route('articles.index'))
            ->assertOk()
            ->assertSee('data-gapp-custom-block="editorial_preview"', false)
            ->assertSee('Aperçu en direct de l’article', false)
            ->assertSee('Synthèse éditoriale', false)
            ->assertSee('Ex. Lancement de la rentrée Solicode', false)
            ->assertSee("triggerFieldHandler('server:suggest_publication_date', 'est_publie', \$event.target.checked)", false);

        // 2. Traitement nommé serveur via /data-calcul (`__handler: suggest_publication_date`)
        $calcRes = $this->actingAs($root)
            ->postJson(route('articles.dataCalcul'), [
                '__handler' => 'suggest_publication_date',
                'est_publie' => true,
                'date_publication' => '',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', (string) $calcRes->json('entity.date_publication'));

        // 3. Lifecycle Hook typé `beforeCreate` (trim + reference slug) + EntityLifecycleEvent sur ArticleService
        $article = app(ArticleService::class)->create([
            'titre' => '  Article Vitrine Gapp  ',
            'contenu' => '<p>Contenu</p>',
            'est_publie' => true,
            'categorie_id' => $cat->id,
        ]);
        $this->assertSame('Article Vitrine Gapp', $article->titre);
        $this->assertStringStartsWith('article-vitrine-gapp-', (string) $article->reference);
        Event::assertDispatched(EntityLifecycleEvent::class, fn (EntityLifecycleEvent $e) => $e->action === 'created' && $e->entityName === 'article');

        // 4. Audit Gapp Studio : 0 stub vide, 3 fichiers custom chirurgicaux 100 % `Garde parent`
        $entry = app(YamlGappRepository::class)->findModelByName('Article');
        $this->assertNotNull($entry);
        $audit = (new CrudCustomizationAnalyzerService())->inspectModel($entry);

        $expectedCustom = [
            'resources/views/article/custom/columns/article.blade.php',
            'resources/views/article/custom/blocks/editorial_preview.blade.php',
            'resources/views/article/custom/slots/show_bottom.blade.php',
        ];
        foreach ($expectedCustom as $relPath) {
            $this->assertContains($relPath, $audit['custom_view_files']);
            $this->assertSame('executed_with_parent', $audit['file_audit_meta'][$relPath]['execution_status'] ?? null);
        }
        $this->assertTrue((bool) ($audit['crud_execution_summary']['gapp_parent_executed'] ?? false));
    }
}
