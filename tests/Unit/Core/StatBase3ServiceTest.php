<?php

namespace Tests\Unit\Core;

use Illuminate\Support\Facades\Cache;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\StatRecord;
use Modules\Core\Services\StatBase3Service;
use Modules\PkgConsolePilotage\Services\ConsoleAbsentsJourService;
use Modules\PkgConsolePilotage\Services\ConsoleActiviteSeanceService;
use Modules\PkgConsolePilotage\Services\ConsoleBesoinAideService;
use Modules\PkgConsolePilotage\Services\ConsoleEncadrementTutoService;
use Modules\PkgConsolePilotage\Services\ConsoleValidationFileService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;
use Modules\PkgStatistiques\Services\Providers\AbsentsJourStatsProvider;
use Modules\PkgStatistiques\Services\StatEngine;
use Tests\TestCase;

class StatBase3ServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    protected function makeFakeStatService(): StatBase3Service
    {
        $engine = app(StatEngine::class);
        $engine->register(new class implements StatMetricProviderInterface {
            public function key(): string { return 'stats.test.console_rows'; }
            public function regime(): StatRegimeEnum { return StatRegimeEnum::CACHE_COURT; }
            public function ttlSeconds(): int { return 60; }
            public function domains(): array { return ['taches']; }
            public function compute(StatScope $scope): array
            {
                return [
                    'summary' => ['total' => 3],
                    'rows' => [
                        ['id' => 101, 'entity_type' => 'apprenant', 'entity_id' => 101, 'apprenant_nom' => 'Youssef Amrani', 'parcours_code' => 'N1', 'priority_score' => 100, 'tone' => 'danger', 'is_urgent' => true],
                        ['id' => 102, 'entity_type' => 'apprenant', 'entity_id' => 102, 'apprenant_nom' => 'Khadija Idrissi', 'parcours_code' => 'N2', 'priority_score' => 30, 'tone' => 'success', 'is_urgent' => false],
                        ['id' => 103, 'entity_type' => 'apprenant', 'entity_id' => 103, 'apprenant_nom' => 'Salma Benali', 'parcours_code' => 'N1', 'priority_score' => 80, 'tone' => 'amber', 'is_urgent' => true],
                    ],
                ];
            }
            public function hasActionsToDo(array $payload): bool { return true; }
        });

        $service = new class extends StatBase3Service {
            protected string $statProviderKey = 'stats.test.console_rows';
            public string $modelName = 'consoleTest';
            protected string $labelAttribute = 'apprenant_nom';
            protected array $statFields = ['apprenant_nom', 'parcours_code', 'priority_score', 'is_urgent'];
            protected array $fieldsSearchable = ['apprenant_nom', 'parcours_code'];
            protected array $invalidationDomains = ['taches'];
        };

        return $service->withScope(new StatScope(role: 'formateur', formateurId: 1, groupeIds: [7], dateReference: '2026-12-31'));
    }

    public function test_paginate_filters_search_urgent_only_and_priority_sort(): void
    {
        $service = $this->makeFakeStatService();

        $all = $service->paginateStateless(['sort' => 'priority_score', 'dir' => 'desc']);
        $this->assertSame(3, $all->total());
        $this->assertInstanceOf(StatRecord::class, $all->items()[0]);
        $this->assertSame(101, $all->items()[0]->getKey());
        $this->assertSame(103, $all->items()[1]->getKey());

        $urgent = $service->paginateStateless(['filters' => ['urgent_only' => '1']]);
        $this->assertSame(2, $urgent->total());

        $byParcours = $service->paginateStateless(['filters' => ['parcours_code' => 'N2']]);
        $this->assertSame(1, $byParcours->total());
        $this->assertSame('Khadija Idrissi', (string) $byParcours->items()[0]);

        $searched = $service->paginateStateless(['search' => 'salma']);
        $this->assertSame(1, $searched->total());
        $this->assertSame(103, $searched->items()[0]->getKey());
    }

    public function test_version_hash_tracks_stat_version_resolver_without_sql(): void
    {
        $service = $this->makeFakeStatService();
        $h1 = $service->getRefreshVersionHash([]);
        $h2 = $service->getRefreshVersionHash([]);
        $this->assertSame($h1, $h2);

        app(StatEngine::class)->versionResolver()->bump('taches', 7);
        $h3 = $service->getRefreshVersionHash([]);
        $this->assertNotSame($h1, $h3);
    }

    public function test_read_only_guards_throw_bl_exception(): void
    {
        $service = $this->makeFakeStatService();
        $record = $service->find(101);
        $this->assertNotNull($record);

        foreach ([
            fn () => $service->create(['apprenant_nom' => 'X']),
            fn () => $service->update(101, ['apprenant_nom' => 'X']),
            fn () => $service->updateOnlyExistanteAttribute(101, ['apprenant_nom' => 'X']),
            fn () => $service->destroy(101),
            fn () => $service->applyInlinePatch($record, ['apprenant_nom' => 'X']),
        ] as $call) {
            $thrown = false;
            try {
                $call();
            } catch (BlException) {
                $thrown = true;
            }
            $this->assertTrue($thrown, 'StatBase3Service doit refuser toute écriture.');
        }
    }

    public function test_generated_console_services_extend_stat_base3_service_and_provider_registered(): void
    {
        $this->assertTrue(app(StatEngine::class)->hasProvider(AbsentsJourStatsProvider::KEY));

        foreach ([
            ConsoleActiviteSeanceService::class => 'stats.engagement.seance',
            ConsoleEncadrementTutoService::class => 'stats.encadrement.tuto',
            ConsoleValidationFileService::class => 'stats.validation.file',
            ConsoleBesoinAideService::class => 'stats.blocage.ouverts',
            ConsoleAbsentsJourService::class => 'stats.assiduite.jour',
        ] as $serviceClass => $expectedKey) {
            $instance = app($serviceClass);
            $this->assertInstanceOf(StatBase3Service::class, $instance);
            $this->assertSame($expectedKey, $instance->statProviderKey());
        }
    }
}
