<?php

namespace Modules\PkgGapp\Services\Traits\GappStudio;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Process;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Services\CrudCustomizationAnalyzerService;

/**
 * Trait d'exécution CLI sécurisée (unitaire et batch multi-modèles) pour Gapp Studio.
 */
trait GappStudioCliTrait
{
    /**
     * Exécute une commande CLI Gapp blanche pour les rôles root et gapp (y compris en APP_ENV=production sous Windows).
     *
     * @return array<string, mixed>
     * @throws AuthorizationException|BlException
     */
    public function executeCliAction(string $action, ?int $eModelId, User $user): array
    {
        if (!$this->canExecuteCli($user)) {
            throw new AuthorizationException(__("Seuls les rôles root et gapp peuvent exécuter des commandes Gapp."));
        }
        if (!in_array($action, self::ALLOWED_CLI_ACTIONS, true)) {
            throw new BlException(__('Commande Gapp non autorisée : :cmd', ['cmd' => $action]));
        }

        $model = null;
        if ($action === 'make:crud') {
            $model = $eModelId ? EModel::query()->find($eModelId) : null;
            if (!$model || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', (string) $model->name)) {
                throw new BlException(__("Modèle cible invalide pour make:crud."));
            }
        }

        $args = match ($action) {
            'meta:status' => ['meta:status', '.'],
            'meta:export' => ['meta:export', '.'],
            'make:crud' => ['make:crud', (string) $model->name, '.'],
        };

        return $this->runRawGappCommand($args, $model);
    }

    /**
     * Exécute make:crud séquentiellement sur une liste de modèles, puis meta:export optionnel en fin de lot.
     *
     * @param array<int, int|string> $eModelIds
     * @return array<string, mixed>
     * @throws AuthorizationException|BlException
     */
    public function executeBatchGenerate(array $eModelIds, bool $exportAfter, User $user): array
    {
        if (!$this->canExecuteCli($user)) {
            throw new AuthorizationException(__("Seuls les rôles root et gapp peuvent exécuter des commandes Gapp."));
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $eModelIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            throw new BlException(__('Sélectionnez au moins un modèle à générer.'));
        }

        $modelsById = EModel::query()->whereIn('id', $ids)->get()->keyBy('id');
        $orderedModels = [];
        foreach ($ids as $id) {
            $model = $modelsById->get($id);
            if (!$model || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', (string) $model->name)) {
                throw new BlException(__('Modèle invalide dans la sélection (:id).', ['id' => $id]));
            }
            $orderedModels[] = $model;
        }

        $steps = [];
        $allSuccess = true;
        $lastExitCode = 0;

        foreach ($orderedModels as $model) {
            $stepResult = $this->runRawGappCommand(['make:crud', (string) $model->name, '.'], $model);
            $steps[] = [
                'model_id' => (int) $model->id,
                'model_name' => (string) $model->name,
                'command' => $stepResult['command'],
                'success' => $stepResult['success'],
                'exit_code' => $stepResult['exit_code'],
                'output' => $stepResult['output'],
                'error_output' => $stepResult['error_output'],
            ];
            if (!$stepResult['success']) {
                $allSuccess = false;
                $lastExitCode = $stepResult['exit_code'];
            }
        }

        $exported = false;
        if ($exportAfter) {
            $exportResult = $this->runRawGappCommand(['meta:export', '.'], null);
            $steps[] = [
                'model_id' => null,
                'model_name' => 'meta:export',
                'command' => $exportResult['command'],
                'success' => $exportResult['success'],
                'exit_code' => $exportResult['exit_code'],
                'output' => $exportResult['output'],
                'error_output' => $exportResult['error_output'],
            ];
            $exported = $exportResult['success'];
            if (!$exportResult['success']) {
                $allSuccess = false;
                $lastExitCode = $exportResult['exit_code'];
            }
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
            'command' => sprintf('batch make:crud (%d modèle%s)%s', count($orderedModels), count($orderedModels) > 1 ? 's' : '', $exportAfter ? ' + meta:export' : ''),
            'output' => $combinedOutput,
            'error_output' => '',
            'exported' => $exported,
            'steps' => $steps,
        ];
    }

    /**
     * @param array<int, string> $args
     * @return array<string, mixed>
     */
    protected function runRawGappCommand(array $args, ?EModel $model): array
    {
        if (app()->runningUnitTests()) {
            return [
                'success' => true,
                'simulated' => true,
                'exit_code' => 0,
                'command' => 'gapp ' . implode(' ', $args),
                'output' => '[TEST] Simulation ' . implode(' ', $args),
                'error_output' => '',
                'audit' => $model ? app(CrudCustomizationAnalyzerService::class)->inspectModel($model) : null,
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
            'audit' => $model ? app(CrudCustomizationAnalyzerService::class)->inspectModel($model) : null,
        ];
    }
}
