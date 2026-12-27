<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Yaml;

/**
 * Calcule le diff directive par directive d'un fichier `gapp/entities/<Pkg>/<Entity>.yaml`
 * modifié hors Studio (VS Code / CLI) face à son dernier snapshot généré ou `git show HEAD:`.
 */
class StudioYamlDiffService
{
    public function __construct(
        private readonly YamlGappRepository $yamlRepo,
    ) {
    }

    public function getSnapshotPath(string $pkg, string $entity): string
    {
        $repoBase = rtrim(str_replace('\\', '/', $this->yamlRepo->getBasePath()), '/');
        $defaultBase = rtrim(str_replace('\\', '/', base_path('gapp')), '/');
        if ($repoBase !== $defaultBase) {
            return $this->yamlRepo->getBasePath()
                . DIRECTORY_SEPARATOR . '.snapshots'
                . DIRECTORY_SEPARATOR . $pkg
                . DIRECTORY_SEPARATOR . "{$entity}.yaml";
        }

        return storage_path("app/gapp/snapshots/{$pkg}/{$entity}.yaml");
    }

    /**
     * Enregistre le snapshot YAML de référence après une génération `make:crud` réussie.
     */
    public function saveSnapshot(string $pkg, string $entity): void
    {
        $sourcePath = $this->yamlRepo->getEntityYamlPath($pkg, $entity);
        if (!is_file($sourcePath)) {
            return;
        }
        $snapPath = $this->getSnapshotPath($pkg, $entity);
        $dir = dirname($snapPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @copy($sourcePath, $snapPath);
    }

    /**
     * Charge le YAML de référence : snapshot généré en priorité, sinon `git show HEAD:...`.
     *
     * @return array<string, mixed>|null
     */
    public function loadBaselineDoc(string $pkg, string $entity): ?array
    {
        $snapPath = $this->getSnapshotPath($pkg, $entity);
        if (is_file($snapPath)) {
            try {
                $parsed = Yaml::parseFile($snapPath);
                return is_array($parsed) ? $parsed : [];
            } catch (\Throwable) {
                return null;
            }
        }

        $repoBase = rtrim(str_replace('\\', '/', $this->yamlRepo->getBasePath()), '/');
        $defaultBase = rtrim(str_replace('\\', '/', base_path('gapp')), '/');
        if ($repoBase !== $defaultBase) {
            return null;
        }

        try {
            $relGitPath = "gapp/entities/{$pkg}/{$entity}.yaml";
            $res = Process::path(base_path())->timeout(5)->run(['git', 'show', "HEAD:{$relGitPath}"]);
            if ($res->successful() && trim($res->output()) !== '') {
                $parsed = Yaml::parse($res->output());
                return is_array($parsed) ? $parsed : [];
            }
        } catch (\Throwable) {
            // Git indisponible ou fichier non suivi
        }

        return null;
    }

    /**
     * Compare `$baselineDoc` et `$currentDoc` sur les 3 sections (`entity`, `attributes`, `relations`)
     * et retourne la liste exacte des directives ajoutées, modifiées ou supprimées.
     *
     * @param array<string, mixed> $baselineDoc
     * @param array<string, mixed> $currentDoc
     * @param array<string, mixed> $modelEntry
     * @return array<int, array<string, mixed>>
     */
    public function diffEntityDocs(
        array $baselineDoc,
        array $currentDoc,
        array $modelEntry,
        int $yamlMtime
    ): array {
        $changes = [];
        $pkg = (string) $modelEntry['package_name'];
        $modelName = (string) $modelEntry['name'];
        $modelId = (int) $modelEntry['id'];
        $updatedIso = date('c', $yamlMtime);

        $fieldsByKey = [];
        foreach (($modelEntry['fields'] ?? []) as $f) {
            $fieldsByKey[(string) ($f['key'] ?? '')] = (int) $f['id'];
        }

        // 1. Directives d'entité
        $beforeEntity = is_array($baselineDoc['entity'] ?? null) ? $baselineDoc['entity'] : [];
        $afterEntity = is_array($currentDoc['entity'] ?? null) ? $currentDoc['entity'] : [];
        $changes = array_merge(
            $changes,
            $this->diffMap('entity', $pkg, $modelName, $modelId, null, null, $beforeEntity, $afterEntity, $updatedIso)
        );

        // 2. Directives d'attributs et de relations
        foreach (['attributes' => 'attribute', 'relations' => 'relation'] as $section => $scope) {
            $beforeSec = is_array($baselineDoc[$section] ?? null) ? $baselineDoc[$section] : [];
            $afterSec = is_array($currentDoc[$section] ?? null) ? $currentDoc[$section] : [];
            $allTargets = array_values(array_unique(array_merge(array_keys($beforeSec), array_keys($afterSec))));

            foreach ($allTargets as $targetKey) {
                $bMap = is_array($beforeSec[$targetKey] ?? null) ? $beforeSec[$targetKey] : [];
                $aMap = is_array($afterSec[$targetKey] ?? null) ? $afterSec[$targetKey] : [];
                $changes = array_merge(
                    $changes,
                    $this->diffMap(
                        $scope,
                        $pkg,
                        $modelName,
                        $modelId,
                        (string) $targetKey,
                        $fieldsByKey[(string) $targetKey] ?? null,
                        $bMap,
                        $aMap,
                        $updatedIso
                    )
                );
            }
        }

        return $changes;
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @return array<int, array<string, mixed>>
     */
    protected function diffMap(
        string $scope,
        string $pkg,
        string $modelName,
        int $modelId,
        ?string $targetKey,
        ?int $fieldId,
        array $before,
        array $after,
        string $updatedIso
    ): array {
        $out = [];
        $allSlugs = array_values(array_unique(array_merge(array_keys($before), array_keys($after))));

        foreach ($allSlugs as $slug) {
            $slugStr = (string) $slug;
            $hadOld = array_key_exists($slugStr, $before);
            $hasNew = array_key_exists($slugStr, $after);
            $oldVal = $hadOld ? $before[$slugStr] : null;
            $newVal = $hasNew ? $after[$slugStr] : null;

            if ($hadOld && $hasNew && $this->valuesEqual($oldVal, $newVal)) {
                continue;
            }

            $def = $this->yamlRepo->findDirectiveDefinition($scope, $slugStr)
                ?? ($scope === 'relation' ? $this->yamlRepo->findDirectiveDefinition('attribute', $slugStr) : null)
                ?? ($scope === 'attribute' ? $this->yamlRepo->findDirectiveDefinition('relation', $slugStr) : null);

            $action = !$hadOld && $hasNew ? 'added' : ($hadOld && !$hasNew ? 'deleted' : 'updated');
            $targetPart = $targetKey !== null ? "{$targetKey}:" : '';
            $changeKey = "external:{$scope}:{$pkg}:{$modelName}:{$targetPart}{$slugStr}";

            $out[] = [
                'change_key' => $changeKey,
                'scope' => $scope,
                'package_name' => $pkg,
                'model_name' => $modelName,
                'model_id' => $modelId,
                'field_id' => $fieldId,
                'target_key' => $targetKey,
                'slug' => $slugStr,
                'title_fr' => (string) ($def['title_fr'] ?? $slugStr),
                'is_implemented' => (bool) ($def['is_implemented'] ?? false),
                'action' => $action,
                'external' => true,
                'can_revert' => true,
                'old_preview' => $hadOld ? $this->previewValue($oldVal) : '—',
                'new_preview' => $hasNew ? $this->previewValue($newVal) : '—',
                'updated_at' => $updatedIso,
            ];
        }

        return $out;
    }

    protected function valuesEqual(mixed $a, mixed $b): bool
    {
        if (is_array($a) || is_array($b)) {
            return json_encode($a) === json_encode($b);
        }
        return $a === $b;
    }

    protected function previewValue(mixed $val): string
    {
        if (is_bool($val)) {
            return $val ? 'Oui' : 'Non';
        }
        if (is_array($val)) {
            return Str::limit((string) json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 64);
        }
        if ($val === null || $val === '') {
            return '—';
        }
        return Str::limit((string) $val, 64);
    }
}
