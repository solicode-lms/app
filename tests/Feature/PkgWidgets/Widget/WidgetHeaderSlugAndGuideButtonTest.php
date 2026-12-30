<?php

namespace Tests\Feature\PkgWidgets\Widget;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class WidgetHeaderSlugAndGuideButtonTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('widgets') || !Schema::hasColumn('widgets', 'definition_metier')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('widgets')) {
            $this->markTestSkipped('Base de test non migrée pour PkgWidgets.');
        }
    }

    public function test_widget_slug_generation_and_header_rendering_across_all_types(): void
    {
        $uid = Str::lower(Str::random(6));
        $role = Role::firstOrCreate(
            ['name' => Role::RESPONSABLE_FORMATION_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::RESPONSABLE_FORMATION_ROLE]
        );
        $user = User::create([
            'name' => 'Widget Header User ' . $uid,
            'email' => "widget.header.{$uid}@example.test",
            'password' => Hash::make('password'),
            'reference' => 'USR-WH-' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        $this->assertSame('absents-jour', AbstractWidget::resolveSlugFromKey('AbsentsJourWidget'));
        $this->assertSame('activite-groupe-seance', AbstractWidget::resolveSlugFromKey('ActiviteGroupeSeanceWidget'));

        foreach ([
            WidgetTypeEnum::CARD,
            WidgetTypeEnum::TABLE,
            WidgetTypeEnum::LISTE,
            WidgetTypeEnum::CHART,
        ] as $type) {
            $handler = new class($type) extends AbstractWidget {
                public function __construct(private WidgetTypeEnum $widgetType)
                {
                }

                public function key(): string
                {
                    return 'ExempleDemo' . ucfirst($this->widgetType->value) . 'Widget';
                }

                public function defaultName(): string
                {
                    return 'Widget Demo ' . $this->widgetType->value;
                }

                public function defaultType(): WidgetTypeEnum
                {
                    return $this->widgetType;
                }

                public function getData(User $user, ?\Modules\PkgWidgets\Models\WidgetUtilisateur $preference = null): WidgetDataResult
                {
                    return match ($this->widgetType) {
                        WidgetTypeEnum::CARD => WidgetDataResult::disponible(['count' => 7]),
                        WidgetTypeEnum::TABLE => WidgetDataResult::disponible([
                            'columns' => ['Col 1'],
                            'rows' => [['Val 1']],
                        ]),
                        WidgetTypeEnum::LISTE => WidgetDataResult::disponible([
                            'items' => [['text' => 'Item 1']],
                        ]),
                        WidgetTypeEnum::CHART => WidgetDataResult::disponible([
                            'items' => [['label' => 'Bar 1', 'value' => 50]],
                        ]),
                    };
                }
            };

            $expectedSlug = 'exemple-demo-' . $type->value;
            $model = new Widget([
                'reference' => $handler->key(),
                'name' => $handler->defaultName(),
                'label' => $handler->defaultLabel(),
                'type' => $type->value,
                'definition_metier' => null,
                'formule_label' => null,
            ]);

            $this->assertSame($expectedSlug, $model->slug);

            $rendered = $handler->render($model, null, $user);
            $html = $rendered['html'];

            $this->assertStringContainsString('data-widget-slug="' . $expectedSlug . '"', $html);
            $this->assertStringContainsString($expectedSlug, $html);
            $this->assertStringContainsString('data-widget-literacy-btn="1"', $html);
            $this->assertStringContainsString('data-widget-guide-info-btn="1"', $html);
            $this->assertStringContainsString('fa-info-circle', $html);
            $this->assertStringNotContainsString('fa-question-circle', $html);
            $this->assertStringNotContainsString('>' . __('Guide') . '<', $html);
            $this->assertStringContainsString('data-widget-literacy-box="1"', $html);

            // Le slug est affiché uniquement dans le panneau info (x-show="showHelp"), jamais dans le header avant clic
            $infoBtnPos = strpos($html, 'data-widget-guide-info-btn="1"');
            $literacyBoxPos = strpos($html, 'data-widget-literacy-box="1"');
            $slugPos = strpos($html, 'data-widget-slug="' . $expectedSlug . '"');
            $this->assertNotFalse($infoBtnPos);
            $this->assertNotFalse($literacyBoxPos);
            $this->assertNotFalse($slugPos);
            $this->assertGreaterThan($infoBtnPos, $literacyBoxPos);
            $this->assertGreaterThan($literacyBoxPos, $slugPos);

            if (in_array($type, [WidgetTypeEnum::TABLE, WidgetTypeEnum::LISTE], true)) {
                $this->assertStringContainsString('data-widget-zone-title="1"', $html);
                $this->assertStringContainsString('data-widget-zone-indicators="1"', $html);
                $this->assertStringContainsString('data-widget-zone-actions="1"', $html);
                $this->assertStringContainsString('data-widget-display-mode-controls="1"', $html);
                $this->assertStringContainsString('data-widget-zone-toggle="indicators"', $html);
                $this->assertStringContainsString('data-widget-zone-toggle="actions"', $html);
                $this->assertStringContainsString('data-widget-collapse-toggle="1"', $html);
                $this->assertStringContainsString('fa-angle-double-down', $html);
                $this->assertStringNotContainsString('fa-expand-alt', $html);
                $this->assertStringNotContainsString('data-widget-cycle-mode-btn="1"', $html);
            } else {
                $this->assertStringNotContainsString('data-widget-zone-indicators="1"', $html);
            }
        }

        // Passage à 2 colonnes depuis le widget de droite : remonte en tête devant le widget de gauche
        $role->givePermissionTo([
            'index-widgetUtilisateur',
            'update-widgetUtilisateur',
            'edit-widgetUtilisateur',
        ]);
        $wLeft = Widget::create([
            'reference' => 'LeftTableWidget_' . $uid,
            'name' => 'Left Widget',
            'label' => 'Left Widget',
            'type' => WidgetTypeEnum::TABLE->value,
            'section' => 'suivi_taches',
            'ordre' => 1,
            'is_active' => true,
            'is_default_visible' => true,
        ]);
        $wRight = Widget::create([
            'reference' => 'RightTableWidget_' . $uid,
            'name' => 'Right Widget',
            'label' => 'Right Widget',
            'type' => WidgetTypeEnum::TABLE->value,
            'section' => 'suivi_taches',
            'ordre' => 2,
            'is_active' => true,
            'is_default_visible' => true,
        ]);
        $wLeft->roles()->sync([$role->id]);
        $wRight->roles()->sync([$role->id]);

        $svc = app(\Modules\PkgWidgets\Services\WidgetUtilisateurService::class);
        $svc->savePreference($user, $wLeft->id, ['ordre' => 1, 'visible' => true, 'parametres' => ['col_span' => 1]]);
        $svc->savePreference($user, $wRight->id, ['ordre' => 2, 'visible' => true, 'parametres' => ['col_span' => 1]]);

        $resp = $this->actingAs($user)
            ->postJson(route('widgetUtilisateurs.savePreference'), [
                'widget_id' => $wRight->id,
                'parametres' => ['col_span' => 2],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $wReal = Widget::firstOrCreate(
            ['reference' => 'AbsentsJourWidget'],
            ['name' => 'Absents du jour', 'label' => 'Absents du jour', 'type' => WidgetTypeEnum::TABLE->value, 'section' => 'suivi_taches', 'ordre' => 1, 'is_active' => true]
        );
        $wReal->roles()->syncWithoutDetaching([$role->id]);
        $renderedReal = app(WidgetService::class)->renderWidget($wReal, null, $user)['html'];
        $this->assertStringContainsString('fa-columns', $renderedReal);

        $orderedIds = $resp->json('ordered_widget_ids');
        $this->assertIsArray($orderedIds);
        $posRight = array_search($wRight->id, $orderedIds, true);
        $posLeft = array_search($wLeft->id, $orderedIds, true);
        $this->assertNotFalse($posRight);
        $this->assertNotFalse($posLeft);
        $this->assertLessThan($posLeft, $posRight);

        // Vérification aussi de la vue error.blade.php (handler absent du registre)
        $orphanWidget = new Widget([
            'reference' => 'OrphanDemoWidget',
            'name' => 'Orphan Demo',
            'type' => 'table',
        ]);
        $errorRendered = app(WidgetService::class)->renderWidget($orphanWidget, null, $user);
        $this->assertStringContainsString('data-widget-slug="orphan-demo"', $errorRendered['html']);
        $this->assertStringContainsString('data-widget-guide-info-btn="1"', $errorRendered['html']);
        $this->assertStringContainsString('data-widget-literacy-box="1"', $errorRendered['html']);
        $this->assertGreaterThan(
            strpos($errorRendered['html'], 'data-widget-literacy-box="1"'),
            strpos($errorRendered['html'], 'data-widget-slug="orphan-demo"')
        );

        // Vérification sur un widget réel du registre (W-03 grouped_activite_groupe_seance)
        $w03Handler = WidgetRegistry::find('ActiviteGroupeSeanceWidget');
        $this->assertNotNull($w03Handler);
        $this->assertSame('activite-groupe-seance', $w03Handler->defaultSlug());
    }
}
