<?php

namespace Modules\PkgGapp\Services\VsDirectives;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Process;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Services\GappEntityService;

/**
 * Exécuteur CLI sécurisé et contrôle d'accès strict (`gapp` et `root` uniquement) pour VS Directives.
 */
class GappCliRunnerService
{
    public const ALLOWED_ACTIONS = ['sync', 'make:crud', 'check:version', 'module:status', 'batch'];

    public function __construct(
        private readonly GappEntityService $entityService,
        private readonly PendingGenerationService $pendingService,
    ) {
    }

    /**
     * Accès exclusivement réservé aux rôles `root` et `gapp`.
     */
    public function canAccess(?User $user): bool
    {
        return $user instanceof User && $user->hasAnyRole(['root', Role::GAPP_ROLE]);
    }

    /**
     * Exécute une commande CLI autorisée sur le projet Laravel courant.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function execute(string $action, array $params, User $user): array
    {
        if (!$this->canAccess($user)) {
            throw new AuthorizationException(__('Accès réservé exclusivement aux rôles gapp et root.'));
        }

        if (!in_array($action, self::ALLOWED_ACTIONS, true)) {
            throw new BlException(__('Commande CLI non autorisée (:action).', ['action' => $action]));
        }

        if ($action === 'batch') {
            return $this->executeBatch($params);
        }

        $entityId = !empty($params['entity_id']) ? (int) $params['entity_id'] : null;
        $entityName = null;
        if ($action === 'make:crud') {
            $entity = $entityId ? $this->entityService->find($entityId) : null;
            if (!$entity) {
                throw new BlException(__('Entité cible introuvable pour make:crud.'));
            }
            $entityName = (string) $entity['name'];
        }

        $command = $this->buildCommand($action, $entityName);
        $result = $this->runShellCommand($command);

        if ($result['success'] && $action === 'make:crud' && $entityId) {
            $this->pendingService->markEntityGenerated($entityId);
        }

        return array_merge($result, [
            'action' => $action,
            'command' => $command,
            'pending_changes' => $this->pendingService->getSummary(),
        ]);
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    protected function executeBatch(array $params): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($params['entity_ids'] ?? [])))));
        if (empty($ids)) {
            throw new BlException(__('Sélectionnez au moins une entité pour la génération par lot.'));
        }

        $logs = [];
        $allSuccess = true;
        foreach ($ids as $id) {
            $entity = $this->entityService->find($id);
            if (!$entity) {
                continue;
            }
            $cmd = $this->buildCommand('make:crud', (string) $entity['name']);
            $res = $this->runShellCommand($cmd);
            $logs[] = "$ {$cmd}\n" . trim($res['output'] . "\n" . $res['error_output']);
            if ($res['success']) {
                $this->pendingService->markEntityGenerated($id);
            } else {
                $allSuccess = false;
            }
        }

        return [
            'success' => $allSuccess,
            'action' => 'batch',
            'command' => 'gapp make:crud [Batch: ' . count($ids) . ']',
            'output' => implode("\n\n", $logs),
            'error_output' => '',
            'pending_changes' => $this->pendingService->getSummary(),
        ];
    }

    protected function buildCommand(string $action, ?string $entityName): string
    {
        $bin = $this->resolveGappBin();

        return match ($action) {
            'sync' => "{$bin} sync .",
            'check:version' => "{$bin} check:version .",
            'module:status' => "{$bin} module:status .",
            'make:crud' => "{$bin} make:crud " . escapeshellarg((string) $entityName) . ' .',
            default => throw new BlException(__('Action CLI inconnue.')),
        };
    }

    protected function resolveGappBin(): string
    {
        foreach (['D:/laravel-builders/gapp3/bin/gapp.js', 'E:/laravel-builders/gapp3/bin/gapp.js'] as $candidate) {
            if (is_file($candidate)) {
                return 'node ' . escapeshellarg($candidate);
            }
        }

        return 'gapp';
    }

    /**
     * @return array{success: bool, exit_code: int, output: string, error_output: string}
     */
    protected function runShellCommand(string $command): array
    {
        if (app()->runningUnitTests()) {
            return [
                'success' => true,
                'simulated' => true,
                'exit_code' => 0,
                'output' => "[TEST] Commande simulée : {$command}",
                'error_output' => '',
            ];
        }

        $res = Process::path(base_path())->timeout(180)->run($command);

        return [
            'success' => $res->successful(),
            'exit_code' => $res->exitCode() ?? 1,
            'output' => trim($res->output()),
            'error_output' => trim($res->errorOutput()),
        ];
    }
}
