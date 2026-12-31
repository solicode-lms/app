<?php

namespace Tests\Unit\PkgStatistiques;

use Illuminate\Support\Facades\Cache;
use Modules\Core\Models\BaseModel;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgStatistiques\Services\StatVersionResolver;
use Tests\TestCase;

class StatEngineTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_memoizes_jit_within_same_request_and_recomputes_after_reset(): void
    {
        $resolver = new StatVersionResolver();
        $engine = new StatEngine($resolver);
        $calls = 0;

        $provider = new class($calls) implements StatMetricProviderInterface {
            public function __construct(public int &$calls) {}
            public function key(): string { return 'stats.test.jit'; }
            public function regime(): StatRegimeEnum { return StatRegimeEnum::JIT; }
            public function ttlSeconds(): int { return 0; }
            public function domains(): array { return ['taches']; }
            public function compute(StatScope $scope): array
            {
                $this->calls++;
                return ['count' => $this->calls];
            }
            public function hasActionsToDo(array $payload): bool { return ($payload['count'] ?? 0) > 0; }
        };

        $engine->register($provider);
        $scope = new StatScope(role: 'formateur', formateurId: 1, groupeIds: [10], dateReference: '2026-12-31');

        $r1 = $engine->resolve('stats.test.jit', $scope);
        $r2 = $engine->resolve('stats.test.jit', $scope);

        $this->assertSame(1, $calls);
        $this->assertSame(1, $r1->payload['count']);
        $this->assertSame(1, $r2->payload['count']);

        $engine->resetRequestMemo();
        $r3 = $engine->resolve('stats.test.jit', $scope);
        $this->assertSame(2, $calls);
        $this->assertSame(2, $r3->payload['count']);
    }

    public function test_cache_court_invalidates_only_bumped_groupe_without_cache_tags(): void
    {
        $resolver = new StatVersionResolver();
        $engine = new StatEngine($resolver);
        $calls = 0;

        $provider = new class($calls) implements StatMetricProviderInterface {
            public function __construct(public int &$calls) {}
            public function key(): string { return 'stats.test.court'; }
            public function regime(): StatRegimeEnum { return StatRegimeEnum::CACHE_COURT; }
            public function ttlSeconds(): int { return 90; }
            public function domains(): array { return ['taches']; }
            public function compute(StatScope $scope): array
            {
                $this->calls++;
                return ['call' => $this->calls, 'groupes' => $scope->groupeIds];
            }
            public function hasActionsToDo(array $payload): bool { return true; }
        };

        $engine->register($provider);

        $scopeA = new StatScope(role: 'formateur', formateurId: 1, groupeIds: [10], dateReference: '2026-12-31');
        $scopeB = new StatScope(role: 'formateur', formateurId: 2, groupeIds: [20], dateReference: '2026-12-31');

        $firstA = $engine->resolve('stats.test.court', $scopeA);
        $firstB = $engine->resolve('stats.test.court', $scopeB);
        $this->assertSame(2, $calls);
        $this->assertFalse($firstA->fromCache);

        // Nouvelle requête (reset memo) : lecture depuis le cache applicatif
        $engine->resetRequestMemo();
        $cachedA = $engine->resolve('stats.test.court', $scopeA);
        $cachedB = $engine->resolve('stats.test.court', $scopeB);
        $this->assertSame(2, $calls);
        $this->assertTrue($cachedA->fromCache);
        $this->assertTrue($cachedB->fromCache);

        // Bump uniquement sur groupe 10 : groupe 10 se recalcule, groupe 20 reste en cache
        $resolver->bump('taches', 10);
        $engine->resetRequestMemo();

        $freshA = $engine->resolve('stats.test.court', $scopeA);
        $stillCachedB = $engine->resolve('stats.test.court', $scopeB);

        $this->assertSame(3, $calls);
        $this->assertFalse($freshA->fromCache);
        $this->assertTrue($stillCachedB->fromCache);
    }

    public function test_bump_for_model_reads_declarative_stat_invalidation_domains(): void
    {
        $resolver = new StatVersionResolver();
        $before = $resolver->getVersion('taches', 42);

        $fakeModel = new class extends BaseModel {
            public array $statInvalidationDomains = [
                ['domain' => 'taches', 'groupe_path' => 'groupe_id'],
            ];
            protected $guarded = [];
        };
        $fakeModel->setRawAttributes(['groupe_id' => 42]);

        $resolver->bumpForModel($fakeModel);

        $this->assertSame($before + 1, $resolver->getVersion('taches', 42));
    }

    public function test_refresh_for_scope_invalidates_cache_and_updates_oldest_timestamp(): void
    {
        $resolver = new StatVersionResolver();
        $engine = new StatEngine($resolver);
        $calls = 0;

        $provider = new class($calls) implements StatMetricProviderInterface {
            public function __construct(public int &$calls) {}
            public function key(): string { return 'stats.test.centre'; }
            public function regime(): StatRegimeEnum { return StatRegimeEnum::CACHE_LONG_ASYNC; }
            public function ttlSeconds(): int { return 600; }
            public function domains(): array { return ['centre']; }
            public function compute(StatScope $scope): array
            {
                $this->calls++;
                return ['v' => $this->calls];
            }
            public function hasActionsToDo(array $payload): bool { return false; }
        };

        $engine->register($provider);
        $scope = new StatScope(role: 'responsable-formation', dateReference: '2026-12-31');

        $r1 = $engine->resolve('stats.test.centre', $scope);
        $this->assertNotNull($engine->getOldestComputedAt());
        $this->assertSame(1, $r1->payload['v']);

        $engine->refreshForScope($scope, ['centre']);
        $r2 = $engine->resolve('stats.test.centre', $scope);
        $this->assertSame(2, $r2->payload['v']);
        $this->assertFalse($r2->fromCache);
    }

    public function test_stat_providers_never_query_database_directly(): void
    {
        $providersDir = base_path('modules/PkgStatistiques/Services/Providers');
        $files = glob($providersDir . '/*.php') ?: [];
        $this->assertNotEmpty($files, 'Aucun StatProvider trouvé dans PkgStatistiques.');

        foreach ($files as $file) {
            $content = (string) file_get_contents($file);
            $name = basename($file);

            $this->assertDoesNotMatchRegularExpression('/\bDB::(table|select|raw|statement)\s*\(/', $content, "{$name} ne doit jamais interroger DB:: directement (passer par le Service propriétaire).");
            $this->assertStringNotContainsString('Illuminate\\Support\\Facades\\DB', $content, "{$name} ne doit pas importer Facades\\DB.");
            $this->assertDoesNotMatchRegularExpression('/::query\s*\(/', $content, "{$name} ne doit pas appeler ::query() directement sur un Model.");
        }
    }
}
