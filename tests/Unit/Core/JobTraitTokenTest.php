<?php

namespace Tests\Unit\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Modules\Core\App\Jobs\TraitementCrudJob;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class JobTraitTokenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->forgetInstance('current_crud_job_token');
    }

    protected function tearDown(): void
    {
        app()->forgetInstance('current_crud_job_token');
        parent::tearDown();
    }

    public function test_execute_job_sets_crud_job_token_accessible_to_base3_service_and_crud_controller(): void
    {
        Bus::fake();
        Auth::setUser(new User(['id' => 999]));
        Auth::guard()->setUser(tap(new User(), fn (User $u) => $u->id = 999));

        $dummyModel = new class extends Model {};

        $service = new class($dummyModel) extends Base3Service {
            public function __construct(Model $model)
            {
                parent::__construct($model);
                $this->moduleName = 'PkgCreationProjet';
                $this->modelName = 'Projet';
            }

            public function afterCreateJob(int $id, string $token): void
            {
            }

            public function triggerCreateJob(int $id): ?string
            {
                return $this->executeJob('after', 'create', $id);
            }
        };

        $token = $service->triggerCreateJob(42);

        $this->assertNotEmpty($token);
        $this->assertSame($token, $service->getCrudJobToken());

        Bus::assertDispatched(TraitementCrudJob::class);

        $controller = new class($service) extends CrudController {
            public function __construct(object $service)
            {
                $this->service = $service;
            }

            public function exposeAppendJobToken(array $payload): array
            {
                return $this->appendJobToken($payload);
            }
        };

        $payload = $controller->exposeAppendJobToken(['success' => true]);
        $this->assertSame($token, $payload['traitement_token'] ?? null);
    }

    public function test_execute_job_returns_null_when_job_method_does_not_exist(): void
    {
        Bus::fake();
        $dummyModel = new class extends Model {};

        $service = new class($dummyModel) extends Base3Service {
            public function __construct(Model $model)
            {
                parent::__construct($model);
                $this->moduleName = 'PkgCreationProjet';
                $this->modelName = 'Projet';
            }

            public function triggerCreateJob(int $id): ?string
            {
                return $this->executeJob('after', 'create', $id);
            }
        };

        $this->assertNull($service->triggerCreateJob(42));
        $this->assertNull($service->getCrudJobToken());
        Bus::assertNotDispatched(TraitementCrudJob::class);
    }
}
