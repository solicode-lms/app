<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Process;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Services\CrudCustomizationAnalyzerService;

/**
 * Exécution CLI Gapp sécurisée (YAML-First : `sync`, `make:crud`, `module:status`, `check:version`) pour Gapp Studio.
 */
class StudioCliService
{
    public const ALLOWED_CLI_ACTIONS = ['sync', 'make:crud', 'module:status', 'check:version'];

    private StudioPendingChangesService $pendingChangesService;

    public function __construct(
        private readonly StudioAccessService $accessService,
        private readonly YamlGappRepository $yamlRepo,
        ?StudioPendingChangesService $pendingChangesService = null,
    ) {
        $this->pendingChangesService = $pendingChangesService ?? app(StudioPendingChangesService::class);
    }

    /**
     * @return array<string, mixed>
     * @throws AuthorizationException|BlException
     */
    public function executeCliAction(string $action, ?int $eModelId, User $user): array
    {
        if (!$this->accessService->canExecuteCli($user)) {
            throw new AuthorizationException(__("Seuls les rôles root et gapp peuvent exécuter des commandes Gapp."));
        }
        if (!in_array($action, self::ALLOWED_CLI_ACTIONS, true)) {
            throw new BlException(__('Commande Gapp non autorisée : :cmd', ['cmd' => $action]));
        }

        $modelEntry = null;
        if ($action === 'make:crud') {
            $modelEntry = $eModelId ? $this->yamlRepo->findModelById($eModelId) : null;
            if (!$modelEntry || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', (string) $modelEntry['name'])) {
                throw new BlException(__("Modèle cible invalide pour make:crud."));
            }
        }

        $args = match ($action) {
            'sync' => ['sync', '.'],
            'module:status' => ['module:status', '.'],
            'check:version' => ['check:version', '.'],
            'make:crud' => ['make:crud', (string) $modelEntry['name'], '.'],
        };

        $res = $this->runRawGappCommand($args, $modelEntry);
        if ($action === 'sync') {
            $this->yamlRepo->clearCache();
        }
        if ($action === 'make:crud' && !empty($res['success']) && $modelEntry) {
            $this->pendingChangesService->clearForModels([(string) $modelEntry['name']]);
        }
        $res['pending_changes'] = $this->pendingChangesService->getPendingSummary();

        return $res;
    }

    /**
     * @param array<int, int|string> $eModelIds
     * @return array<string, mixed>
     * @throws AuthorizationException|BlException
     */
    public function executeBatchGenerate(array $eModelIds, bool $syncBefore, User $user): array
    {
        if (!$this->accessService->canExecuteCli($user)) {
            throw new AuthorizationException(__("Seuls les rôles root et gapp peuvent exécuter des commandes Gapp."));
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $eModelIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            throw new BlException(__('Sélectionnez au moins une entité à générer.'));
        }

        $orderedModels = [];
        foreach ($ids as $id) {
            $modelEntry = $this->yamlRepo->findModelById($id);
            if (!$modelEntry || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', (string) $modelEntry['name'])) {
                throw new BlException(__('Entité invalide dans la sélection (:id).', ['id' => $id]));
            }
            $orderedModels[] = $modelEntry;
        }

        $steps = [];
        $allSuccess = true;
        $lastExitCode = 0;

        if ($syncBefore) {
            $syncResult = $this->runRawGappCommand(['sync', '.'], null);
            $steps[] = [
                'model_id' => null,
                'model_name' => 'sync',
                'command' => $syncResult['command'],
                'success' => $syncResult['success'],
                'exit_code' => $syncResult['exit_code'],
                'output' => $syncResult['output'],
                'error_output' => $syncResult['error_output'],
            ];
            if (!$syncResult['success']) {
                $allSuccess = false;
                $lastExitCode = $syncResult['exit_code'];
            }
            $this->yamlRepo->clearCache();
        }

        $succeededModels = [];
        foreach ($orderedModels as $modelEntry) {
            $stepResult = $this->runRawGappCommand(['make:crud', (string) $modelEntry['name'], '.'], $modelEntry);
            $steps[] = [
                'model_id' => (int) $modelEntry['id'],
                'model_name' => (string) $modelEntry['name'],
                'command' => $stepResult['command'],
                'success' => $stepResult['success'],
                'exit_code' => $stepResult['exit_code'],
                'output' => $stepResult['output'],
                'error_output' => $stepResult['error_output'],
            ];
            if ($stepResult['success']) {
                $succeededModels[] = (string) $modelEntry['name'];
            } else {
                $allSuccess = false;
                $lastExitCode = $stepResult['exit_code'];
            }
        }

        if ($succeededModels !== []) {
            $this->pendingChangesService->clearForModels($succeededModels);
        }

        $combinedOutput = collect($steps)->map(static function (array $s): string {
            $header = '>>> ' . $s['command'] . ' [' . ($s['success'] ? 'OK' : 'ERR ' . $s['exit_code']) . ']';
            $body = trim($s['output'] . ($s['error_output'] !== '' ? "\n" . $s['error_output'] : ''));
            return $body !== '' ? $header . "\n" . $body : $header;
        })->implode("\n\n");

        return [
            'success' => $allSuccess,
            'simulated' => app()->runningUnitTests(),
            'exit_code' => $allSuccess ? 0 : $lastExitCode,
            'command' => sprintf('batch make:crud (%d entité%s)%s', count($orderedModels), count($orderedModels) > 1 ? 's' : '', $syncBefore ? ' + sync' : ''),
            'output' => $combinedOutput,
            'error_output' => '',
            'synced' => $syncBefore && $allSuccess,
            'steps' => $steps,
            'pending_changes' => $this->pendingChangesService->getPendingSummary(),
        ];
    }

    /**
     * @param array<int, string> $args
     * @param array<string, mixed>|null $modelEntry
     * @return array<string, mixed>
     */
    protected function runRawGappCommand(array $args, ?array $modelEntry): array
    {
        $audit = $modelEntry
            ? app(CrudCustomizationAnalyzerService::class)->inspectModel($modelEntry)
            : null;

        if (app()->runningUnitTests()) {
            return [
                'success' => true,
                'simulated' => true,
                'exit_code' => 0,
                'command' => 'gapp ' . implode(' ', $args),
                'output' => '[TEST] Simulation ' . implode(' ', $args),
                'error_output' => '',
                'audit' => $audit,
            ];
        }

        $gappBin = (string) (config('app.gapp_path') ?: env('GAPP_PATH') ?: 'gapp.cmd');
        $result = Process::path(base_path())->timeout(180)->run(array_merge([$gappBin], $args));

        return [
            'success' => $result->successful(),
            'simulated' => false,
            'exit_code' => (int) ($result->exitCode() ?? 1),
            'command' => 'gapp ' . implode(' ', $args),
            'output' => trim($result->output()),
            'error_output' => trim($result->errorOutput()),
            'audit' => $audit,
        ];
    }
}
