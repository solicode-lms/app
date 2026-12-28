<?php

namespace Modules\PkgGapp\Services\VsDirectives;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Services\CatalogueDirectiveService;
use Modules\PkgGapp\Services\GappAppliedDirectiveService;
use Modules\PkgGapp\Services\GappEntityService;

/**
 * Journal des modifications non générées et annulation unitaire (`revert`) pour VS Directives.
 * 100 % agnostique du support de stockage des entités : toute annulation passe par les Services CRUD Native.
 */
class PendingGenerationService
{
    private ?string $journalPath = null;

    public function __construct(
        private readonly GappEntityService $entityService,
        private readonly GappAppliedDirectiveService $appliedDirectiveService,
        private readonly CatalogueDirectiveService $catalogueService,
    ) {
    }

    public function setJournalPath(?string $path): void
    {
        $this->journalPath = $path;
    }

    protected function resolveJournalPath(): string
    {
        return $this->journalPath ?? storage_path('app/vs-directives/pending-changes.json');
    }

    /**
     * Enregistre une mutation (création, modification ou suppression d'une directive).
     *
     * @param array<string, mixed> $mutation
     */
    public function recordMutation(array $mutation): void
    {
        $items = $this->readJournal();
        $entityId = !empty($mutation['entity_id']) ? (int) $mutation['entity_id'] : null;
        $entityName = (string) ($mutation['entity_name'] ?? 'Projet');
        $scope = (string) ($mutation['scope'] ?? 'entity');
        $targetKey = (string) ($mutation['target_key'] ?? '');
        $slug = (string) ($mutation['slug'] ?? '');
        $changeKey = implode(':', [$entityId ?? 0, $scope, $targetKey, $slug]);

        $hadOld = (bool) ($mutation['had_old_value'] ?? false);
        $oldVal = $mutation['old_value'] ?? null;
        $hasNew = (bool) ($mutation['has_new_value'] ?? true);
        $newVal = $mutation['new_value'] ?? null;

        if (isset($items[$changeKey])) {
            $hadOld = (bool) $items[$changeKey]['had_old_value'];
            $oldVal = $items[$changeKey]['old_value'];
        }

        if ($hadOld === $hasNew && $this->formatPreview($oldVal) === $this->formatPreview($newVal)) {
            unset($items[$changeKey]);
        } else {
            $action = !$hadOld && $hasNew ? 'added' : ($hadOld && !$hasNew ? 'deleted' : 'updated');
            $items[$changeKey] = [
                'change_key' => $changeKey,
                'entity_id' => $entityId,
                'entity_name' => $entityName,
                'package_name' => (string) ($mutation['package_name'] ?? ''),
                'scope' => $scope,
                'target_key' => $targetKey,
                'slug' => $slug,
                'catalogue_directive_id' => (int) ($mutation['catalogue_directive_id'] ?? 0),
                'action' => $action,
                'had_old_value' => $hadOld,
                'old_value' => $oldVal,
                'has_new_value' => $hasNew,
                'new_value' => $newVal,
                'old_preview' => $hadOld ? $this->formatPreview($oldVal) : '—',
                'new_preview' => $hasNew ? $this->formatPreview($newVal) : '(supprimée)',
                'updated_at' => now()->format('Y-m-d H:i:s'),
            ];
        }

        $this->writeJournal($items);
    }

    /**
     * Retourne le récapitulatif groupé par entité + Projet pour Source Control & Status Bar.
     *
     * @return array<string, mixed>
     */
    public function getSummary(): array
    {
        $items = array_values($this->readJournal());
        $projectChanges = [];
        $groups = [];

        foreach ($items as $ch) {
            if (($ch['scope'] ?? '') === 'project' || empty($ch['entity_id'])) {
                $projectChanges[] = $ch;
                continue;
            }
            $eId = (int) $ch['entity_id'];
            if (!isset($groups[$eId])) {
                $groups[$eId] = [
                    'entity_id' => $eId,
                    'entity_name' => (string) $ch['entity_name'],
                    'package_name' => (string) ($ch['package_name'] ?? ''),
                    'changes' => [],
                ];
            }
            $groups[$eId]['changes'][] = $ch;
        }

        return [
            'total_changes' => count($items),
            'total_entities' => count($groups),
            'dirty_entity_ids' => array_keys($groups),
            'project_changes' => $projectChanges,
            'groups' => array_values($groups),
        ];
    }

    /**
     * Annule un changement en restaurant son état précédent EXCLUSIVEMENT via les Services CRUD Native.
     *
     * @return array<string, mixed>
     */
    public function revertChange(string $changeKey): array
    {
        $items = $this->readJournal();
        if (!isset($items[$changeKey])) {
            throw new BlException(__('Modification en attente introuvable (:key).', ['key' => $changeKey]));
        }

        $ch = $items[$changeKey];
        $entityId = !empty($ch['entity_id']) ? (int) $ch['entity_id'] : null;
        $scope = (string) $ch['scope'];
        $targetKey = (string) ($ch['target_key'] ?? '');
        $slug = (string) $ch['slug'];

        $catDef = !empty($ch['catalogue_directive_id'])
            ? $this->catalogueService->find((int) $ch['catalogue_directive_id'])
            : $this->catalogueService->all()->first(static fn ($d) => ($d['scope'] ?? '') === $scope && ($d['slug'] ?? '') === $slug);

        $current = $this->appliedDirectiveService->all()->first(static function ($d) use ($entityId, $scope, $targetKey, $catDef) {
            return ($d['scope'] ?? '') === $scope
                && (int) ($d['gapp_entity_id'] ?? 0) === (int) ($entityId ?? 0)
                && (string) ($d['target_key'] ?? '') === $targetKey
                && $catDef && (int) ($d['catalogue_directive_id'] ?? 0) === (int) $catDef['id'];
        });

        if (empty($ch['had_old_value'])) {
            if ($current) {
                $this->appliedDirectiveService->destroy((int) $current['id']);
            }
        } elseif ($catDef) {
            $payload = [
                'scope' => $scope,
                'gapp_entity_id' => $entityId,
                'target_key' => $targetKey,
                'catalogue_directive_id' => (int) $catDef['id'],
                'value' => $ch['old_value'],
            ];
            if ($current) {
                $this->appliedDirectiveService->update((int) $current['id'], $payload);
            } else {
                $this->appliedDirectiveService->create($payload);
            }
        }

        unset($items[$changeKey]);
        $this->writeJournal($items);

        return $this->getSummary();
    }

    /**
     * Efface l'état non généré d'une entité après exécution réussie de `gapp make:crud`.
     */
    public function markEntityGenerated(int $entityId): void
    {
        $items = $this->readJournal();
        foreach ($items as $key => $ch) {
            if ((int) ($ch['entity_id'] ?? 0) === $entityId) {
                unset($items[$key]);
            }
        }
        $this->writeJournal($items);
    }

    public function clearAll(): void
    {
        $this->writeJournal([]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function readJournal(): array
    {
        $path = $this->resolveJournalPath();
        if (!is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string, array<string, mixed>> $items
     */
    protected function writeJournal(array $items): void
    {
        $path = $this->resolveJournalPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        file_put_contents($path, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    protected function formatPreview(mixed $val): string
    {
        if ($val === null) {
            return '—';
        }
        if (is_bool($val)) {
            return $val ? 'true' : 'false';
        }
        if (is_array($val)) {
            return (string) json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return (string) $val;
    }
}
