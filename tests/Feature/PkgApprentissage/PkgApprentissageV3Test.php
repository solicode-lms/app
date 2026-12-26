<?php

namespace Tests\Feature\PkgApprentissage;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprentissage\Controllers\RealisationChapitreController;
use Modules\PkgApprentissage\Controllers\RealisationCompetenceController;
use Modules\PkgApprentissage\Controllers\RealisationMicroCompetenceController;
use Modules\PkgApprentissage\Controllers\RealisationModuleController;
use Modules\PkgApprentissage\Controllers\RealisationUaController;
use Modules\PkgApprentissage\Controllers\RealisationUaProjetController;
use Modules\PkgApprentissage\Controllers\RealisationUaPrototypeController;
use Modules\PkgApprentissage\Services\RealisationChapitreService;
use Modules\PkgApprentissage\Services\RealisationCompetenceService;
use Modules\PkgApprentissage\Services\RealisationMicroCompetenceService;
use Modules\PkgApprentissage\Services\RealisationModuleService;
use Modules\PkgApprentissage\Services\RealisationUaProjetService;
use Modules\PkgApprentissage\Services\RealisationUaPrototypeService;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class PkgApprentissageV3Test extends TestCase
{
    use DatabaseTransactions;

    public function createApplication()
    {
        $app = parent::createApplication();

        if (!Schema::hasTable('realisation_modules') || !Schema::hasTable('users')) {
            config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
            DB::purge('mysql');
        }

        return $app;
    }

    public function test_architecture_v3_and_business_only_etats(): void
    {
        $controllers = [
            RealisationChapitreController::class => 'embedded_crud',
            RealisationUaProjetController::class => 'embedded_crud',
            RealisationUaPrototypeController::class => 'embedded_crud',
            RealisationUaController::class => 'embedded_crud',
            RealisationMicroCompetenceController::class => 'full_crud',
            RealisationCompetenceController::class => 'full_crud',
            RealisationModuleController::class => 'full_crud',
        ];

        foreach ($controllers as $controllerClass => $expectedMode) {
            $this->assertTrue(is_subclass_of($controllerClass, CrudController::class), "{$controllerClass} doit étendre CrudController");
            $this->assertSame($expectedMode, $controllerClass::GAPP_GENERATION_MODE);
        }

        foreach ([
            RealisationChapitreService::class,
            RealisationUaProjetService::class,
            RealisationUaPrototypeService::class,
            RealisationUaService::class,
            RealisationMicroCompetenceService::class,
            RealisationCompetenceService::class,
            RealisationModuleService::class,
        ] as $serviceClass) {
            $this->assertTrue(is_subclass_of($serviceClass, Base3Service::class), "{$serviceClass} doit étendre Base3Service");
        }

        // Les 5 tables d'états sont en business_only (aucune route CRUD HTTP)
        foreach ([
            'etatRealisationChapitres.index',
            'etatRealisationCompetences.index',
            'etatRealisationMicroCompetences.index',
            'etatRealisationModules.index',
            'etatRealisationUas.index',
        ] as $removedRoute) {
            $this->assertFalse(Route::has($removedRoute), "Route {$removedRoute} doit être supprimée en business_only");
        }

        // Seuil < 300 lignes sur tous les Services & Traits de PkgApprentissage
        $serviceFiles = glob(base_path('modules/PkgApprentissage/Services/*.php')) ?: [];
        $traitFiles = glob(base_path('modules/PkgApprentissage/Services/Traits/*/*.php')) ?: [];
        foreach (array_merge($serviceFiles, $traitFiles) as $file) {
            $lines = count(file($file) ?: []);
            $this->assertLessThan(300, $lines, "{$file} dépasse 300 lignes ({$lines})");
        }
    }

    public function test_all_v3_routes_render_active_ui_and_json_for_root(): void
    {
        if (!Schema::hasTable('realisation_modules') || !Schema::hasTable('users')) {
            $this->markTestSkipped('Base de test non migrée pour PkgApprentissage.');
        }

        $uid = Str::lower(Str::random(6));
        $role = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);
        $root = User::create([
            'name' => 'Root Apprentissage ' . $uid,
            'email' => 'root-app-' . $uid . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-APP-ROOT-' . strtoupper($uid),
            'must_change_password' => false,
        ]);
        $root->assignRole($role);

        $expectedContentsByRoute = [
            'realisationModules.index' => ['drilldown_index_url', 'note_sur_40', 'bareme_non_evalue_cache', 'progression_ideal_cache', 'has_missing_evaluations'],
            'realisationCompetences.index' => ['competence_label', 'bareme_non_evalue_cache', 'progression_ideal_cache'],
            'realisationMicroCompetences.index' => ['micro_label', 'lien_livrable', 'progression_ideal_cache'],
            'realisationUas.index' => ['ua_label', 'note_cc_cache', 'bareme_non_evalue_cache', 'progression_ideal_cache'],
            'realisationChapitres.index' => ['chapitre_lien', 'etat_realisation_chapitre_id'],
            'realisationUaPrototypes.index' => ['qcm_pourcentage', 'criteres_html', 'livrables_realises'],
            'realisationUaProjets.index' => ['prototype_summary', 'criteres_html', 'livrables_realises'],
        ];

        foreach ([
            'realisationModule',
            'realisationCompetence',
            'realisationMicroCompetence',
            'realisationUa',
            'realisationUaPrototype',
            'realisationUaProjet',
            'realisationChapitre',
        ] as $entityDir) {
            $customPath = base_path("modules/PkgApprentissage/resources/views/{$entityDir}/custom/_table.blade.php");
            $this->assertFileExists($customPath);
            $this->assertSame("@extends('PkgApprentissage::{$entityDir}._table')", trim(file_get_contents($customPath) ?: ''));
        }

        foreach ($expectedContentsByRoute as $routeName => $expectedStrings) {
            $html = $this->actingAs($root)->get(route($routeName))->assertOk()->getContent();
            foreach ($expectedStrings as $needle) {
                $this->assertStringContainsString($needle, $html, "{$routeName} doit rendre {$needle}");
            }
            $this->actingAs($root)->getJson(route($routeName))->assertOk()->assertJsonStructure(['data', 'meta']);
        }

        // exportCanevas sans filtres redirige avec warning
        $this->actingAs($root)
            ->get(route('realisationModules.exportCanevas'))
            ->assertRedirect(route('realisationModules.index'))
            ->assertSessionHas('warning');
    }
}
