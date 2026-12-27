<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Symfony\Component\Yaml\Yaml;

/**
 * Journal persistant sans BDD (`storage/app/gapp/pending-changes.yaml`) des directives modifiées
 * et non encore régénérées dans Gapp Studio, avec détection `mtime` hors Studio et purge automatique via `.gapp.json`.
 */
class StudioPendingChangesService
{
    /** @var array<string, array<string, mixed>> */
    private array $gappJsonCache = [];
    private StudioYamlDiffService $yamlDiffService;

    public function __construct(
        private readonly YamlGappRepository $yamlRepo,
        ?StudioYamlDiffService $yamlDiffService = null,
    ) {
        $this->yamlDiffService = $yamlDiffService ?? app(StudioYamlDiffService::class);
    }

    /**
     * Emplacement du fichier journal : `storage/app/gapp/pending-changes.yaml` en normal,
     * ou isolé dans le dossier temporaire lorsque `YamlGappRepository` est redirigé en test.
     */
    public function getPendingFilePath(): string
    {
        $repoBase = rtrim(str_replace('\\', '/', $this->yamlRepo->getBasePath()), '/');
        $defaultBase = rtrim(str_replace('\\', '/', base_path('gapp')), '/');
        if ($repoBase !== $defaultBase) {
            return $this->yamlRepo->getBasePath() . DIRECTORY_SEPARATOR . '.pending-changes.yaml';
        }

        return storage_path('app/gapp/pending-changes.yaml');
    }

    /**
     * Enregistre un changement de directive (ajout, modification ou suppression).
     * Préserve l'ancienne valeur initiale avant génération et retire l'entrée si on revient à la valeur d'origine.
     *
     * @param array<string, mixed> $payload
     */
    public function recordChange(array $payload): void
    {
        $scope = (string) ($payload['scope'] ?? 'attribute');
        $pkg = isset($payload['package_name']) ? (string) $payload['package_name'] : null;
        $model = isset($payload['model_name']) ? (string) $payload['model_name'] : null;
        $targetKey = isset($payload['target_key']) ? (string) $payload['target_key'] : null;
        $slug = (string) ($payload['slug'] ?? '');
        if ($slug === '') {
            return;
        }

        $changeKey = $this->buildChangeKey($scope, $pkg, $model, $targetKey, $slug);
        $entries = $this->readRawEntries();
        $existing = $entries[$changeKey] ?? null;

        $origHadOld = $existing !== null
            ? (bool) ($existing['had_old_value'] ?? false)
            : (bool) ($payload['had_old_value'] ?? false);
        $origOld = $existing !== null
            ? ($existing['old_value'] ?? null)
            : ($payload['old_value'] ?? null);

        $hasNew = (bool) ($payload['has_new_value'] ?? false);
        $newValue = $payload['new_value'] ?? null;

        // Annulation naturelle : ajouté puis supprimé, ou retour exact à l'ancienne valeur
        if ((!$origHadOld && !$hasNew) || ($origHadOld && $hasNew && $this->valuesEqual($origOld, $newValue))) {
            if (isset($entries[$changeKey])) {
                unset($entries[$changeKey]);
                $this->writeRawEntries($entries);
            }
            return;
        }

        $action = !$origHadOld && $hasNew
            ? 'added'
            : ($origHadOld && !$hasNew ? 'deleted' : 'updated');

        $entries[$changeKey] = [
            'change_key' => $changeKey,
            'scope' => $scope,
            'package_name' => $pkg,
            'model_name' => $model,
            'target_key' => $targetKey,
            'slug' => $slug,
            'title_fr' => (string) ($payload['title_fr'] ?? $slug),
            'is_implemented' => (bool) ($payload['is_implemented'] ?? false),
            'action' => $action,
            'had_old_value' => $origHadOld,
            'old_value' => $origOld,
            'has_new_value' => $hasNew,
            'new_value' => $newValue,
            'updated_at' => now()->toIso8601String(),
        ];

        $this->writeRawEntries($entries);
    }

    /**
     * Retourne le récapitulatif complet pour le tiroir latéral (Drawer) Gapp Studio.
     *
     * @return array<string, mixed>
     */
    public function getPendingSummary(?bool $detectExternalYaml = null): array
    {
        $this->gappJsonCache = [];
        $entries = $this->readRawEntries();
        $index = $this->yamlRepo->getIndex();

        // 1. Auto-purge des entrées déjà régénérées (via `.gapp.json` updated_at)
        $purged = false;
        foreach ($entries as $key => $entry) {
            $pkg = (string) ($entry['package_name'] ?? '');
            $model = (string) ($entry['model_name'] ?? '');
            if ($pkg === '' || $model === '') {
                continue;
            }
            $lastGenTs = $this->getModelLastGeneratedAt($pkg, $model);
            $entryTs = strtotime((string) ($entry['updated_at'] ?? '')) ?: 0;
            if ($lastGenTs !== null && $entryTs > 0 && $entryTs <= $lastGenTs) {
                unset($entries[$key]);
                $purged = true;
            }
        }
        if ($purged) {
            $this->writeRawEntries($entries);
        }

        $projectChanges = [];
        $groupsByKey = [];

        foreach ($entries as $entry) {
            $scope = (string) ($entry['scope'] ?? 'attribute');
            $formatted = $this->formatChangeForUi($entry, $index);

            if ($scope === 'project') {
                $projectChanges[] = $formatted;
                continue;
            }

            $pkg = (string) ($entry['package_name'] ?? '');
            $modelName = (string) ($entry['model_name'] ?? '');
            $groupKey = "{$pkg}::{$modelName}";
            $modelEntry = $index['models_by_name'][$modelName] ?? null;

            if (!isset($groupsByKey[$groupKey])) {
                $lastGenTs = $this->getModelLastGeneratedAt($pkg, $modelName);
                $groupsByKey[$groupKey] = [
                    'group_key' => $groupKey,
                    'model_id' => $modelEntry ? (int) $modelEntry['id'] : null,
                    'model_name' => $modelName,
                    'package_name' => $pkg,
                    'generation_mode' => (string) ($modelEntry['entity_directives']['generation'] ?? 'business_only'),
                    'last_generated_at' => $lastGenTs ? date('Y-m-d H:i', $lastGenTs) : null,
                    'external_modified' => false,
                    'latest_updated_at' => (string) ($entry['updated_at'] ?? ''),
                    'changes' => [],
                ];
            }

            $groupsByKey[$groupKey]['changes'][] = $formatted;
            if (strcmp((string) ($entry['updated_at'] ?? ''), $groupsByKey[$groupKey]['latest_updated_at']) > 0) {
                $groupsByKey[$groupKey]['latest_updated_at'] = (string) ($entry['updated_at'] ?? '');
            }
        }

        // 2. Détection hors Studio (`mtime` YAML > `.gapp.json updated_at + 3s`) sur le dossier réel
        $isRealRepo = rtrim(str_replace('\\', '/', $this->yamlRepo->getBasePath()), '/')
            === rtrim(str_replace('\\', '/', base_path('gapp')), '/');
        $shouldDetectExternal = $detectExternalYaml ?? $isRealRepo;

        if ($shouldDetectExternal) {
            foreach (($index['models_by_id'] ?? []) as $modelEntry) {
                $genMode = (string) ($modelEntry['entity_directives']['generation'] ?? 'business_only');
                if (!in_array($genMode, ['full_crud', 'embedded_crud'], true)) {
                    continue;
                }
                $entityPath = (string) ($modelEntry['entity_path'] ?? '');
                if ($entityPath === '' || !is_file($entityPath)) {
                    continue;
                }
                $pkg = (string) $modelEntry['package_name'];
                $modelName = (string) $modelEntry['name'];
                $lastGenTs = $this->getModelLastGeneratedAt($pkg, $modelName);
                $yamlMtime = @filemtime($entityPath) ?: 0;

                if ($lastGenTs !== null && $yamlMtime > ($lastGenTs + 3)) {
                    $groupKey = "{$pkg}::{$modelName}";
                    $baselineDoc = $this->yamlDiffService->loadBaselineDoc($pkg, $modelName);
                    $currentDoc = is_array($modelEntry['entity_doc'] ?? null) ? $modelEntry['entity_doc'] : [];

                    $externalChanges = [];
                    if ($baselineDoc !== null) {
                        $externalChanges = $this->yamlDiffService->diffEntityDocs($baselineDoc, $currentDoc, $modelEntry, $yamlMtime);
                        if ($externalChanges === []) {
                            continue;
                        }
                    } else {
                        $externalChanges = [[
                            'change_key' => "external:{$pkg}:{$modelName}",
                            'scope' => 'entity',
                            'package_name' => $pkg,
                            'model_name' => $modelName,
                            'model_id' => (int) $modelEntry['id'],
                            'field_id' => null,
                            'target_key' => null,
                            'slug' => "{$modelName}.yaml",
                            'title_fr' => __('Fichier YAML modifié hors Studio'),
                            'is_implemented' => true,
                            'action' => 'external_yaml',
                            'external' => true,
                            'can_revert' => false,
                            'old_preview' => 'Généré : ' . date('Y-m-d H:i', $lastGenTs),
                            'new_preview' => 'Modifié : ' . date('Y-m-d H:i', $yamlMtime),
                            'updated_at' => date('c', $yamlMtime),
                        ]];
                    }

                    if (!isset($groupsByKey[$groupKey])) {
                        $groupsByKey[$groupKey] = [
                            'group_key' => $groupKey,
                            'model_id' => (int) $modelEntry['id'],
                            'model_name' => $modelName,
                            'package_name' => $pkg,
                            'generation_mode' => $genMode,
                            'last_generated_at' => date('Y-m-d H:i', $lastGenTs),
                            'external_modified' => true,
                            'latest_updated_at' => date('c', $yamlMtime),
                            'changes' => $externalChanges,
                        ];
                    } else {
                        $existingSigs = [];
                        foreach ($groupsByKey[$groupKey]['changes'] as $existingCh) {
                            $existingSigs[] = ($existingCh['scope'] ?? '') . ':' . ($existingCh['target_key'] ?? '') . ':' . ($existingCh['slug'] ?? '');
                        }
                        foreach ($externalChanges as $extCh) {
                            $sig = ($extCh['scope'] ?? '') . ':' . ($extCh['target_key'] ?? '') . ':' . ($extCh['slug'] ?? '');
                            if (!in_array($sig, $existingSigs, true)) {
                                $groupsByKey[$groupKey]['changes'][] = $extCh;
                            }
                        }
                        $groupsByKey[$groupKey]['external_modified'] = true;
                    }
                }
            }
        }

        $groups = array_values($groupsByKey);
        usort($groups, static fn (array $a, array $b): int => strcmp($b['latest_updated_at'], $a['latest_updated_at']));

        $dirtyModelIds = [];
        $entityChangesCount = 0;
        foreach ($groups as $g) {
            if (!empty($g['model_id'])) {
                $dirtyModelIds[] = (int) $g['model_id'];
            }
            $entityChangesCount += count($g['changes']);
        }

        return [
            'total_changes' => count($projectChanges) + $entityChangesCount,
            'total_models' => count($groups),
            'dirty_model_ids' => array_values(array_unique($dirtyModelIds)),
            'project_changes' => $projectChanges,
            'groups' => $groups,
        ];
    }

    /**
     * Annule un changement enregistré dans Studio en restaurant `old_value` (ou en supprimant la directive ajoutée).
     *
     * @return array<string, mixed>
     * @throws BlException
     */
    public function revertChange(string $changeKey): array
    {
        if (str_starts_with($changeKey, 'external:')) {
            return $this->revertExternalChange($changeKey);
        }

        $entries = $this->readRawEntries();
        if (!isset($entries[$changeKey])) {
            throw new BlException(__('Modification en attente introuvable (:key).', ['key' => $changeKey]));
        }

        $entry = $entries[$changeKey];
        $scope = (string) ($entry['scope'] ?? '');
        $pkg = (string) ($entry['package_name'] ?? '');
        $model = (string) ($entry['model_name'] ?? '');
        $targetKey = (string) ($entry['target_key'] ?? '');
        $slug = (string) ($entry['slug'] ?? '');
        $hadOld = (bool) ($entry['had_old_value'] ?? false);
        $oldVal = $entry['old_value'] ?? null;

        if ($scope === 'project') {
            $project = $this->yamlRepo->getProject();
            $project['directives'] = is_array($project['directives'] ?? null) ? $project['directives'] : [];
            if ($hadOld) {
                $project['directives'][$slug] = $oldVal;
            } else {
                unset($project['directives'][$slug]);
            }
            $this->yamlRepo->writeProject($project);
        } else {
            if ($pkg === '' || $model === '') {
                throw new BlException(__('Entité cible introuvable pour annuler :key.', ['key' => $changeKey]));
            }
            $doc = $this->yamlRepo->readEntityYaml($pkg, $model);
            if ($scope === 'entity') {
                $doc['entity'] = is_array($doc['entity'] ?? null) ? $doc['entity'] : [];
                if ($hadOld) {
                    $doc['entity'][$slug] = $oldVal;
                } else {
                    unset($doc['entity'][$slug]);
                }
            } else {
                $section = $scope === 'relation' ? 'relations' : 'attributes';
                $doc[$section] = is_array($doc[$section] ?? null) ? $doc[$section] : [];
                $doc[$section][$targetKey] = is_array($doc[$section][$targetKey] ?? null) ? $doc[$section][$targetKey] : [];
                if ($hadOld) {
                    $doc[$section][$targetKey][$slug] = $oldVal;
                } else {
                    unset($doc[$section][$targetKey][$slug]);
                }
            }
            $this->yamlRepo->writeEntityYaml($pkg, $model, $doc);
        }

        unset($entries[$changeKey]);
        $this->writeRawEntries($entries);

        return $this->getPendingSummary();
    }

    /**
     * Purge les changements après `gapp make:crud` (par liste de noms d'entités, ou purge globale si `null`).
     *
     * @param array<int, string>|null $modelNames
     */
    public function clearForModels(?array $modelNames = null): void
    {
        if ($modelNames === null) {
            $this->writeRawEntries([]);
            return;
        }

        $targets = array_values(array_filter(array_map('strval', $modelNames)));
        if ($targets === []) {
            return;
        }

        // Mettre à jour les snapshots de référence après génération réussie
        $index = $this->yamlRepo->getIndex();
        foreach ($targets as $modelName) {
            $m = $index['models_by_name'][$modelName] ?? null;
            if ($m) {
                $this->yamlDiffService->saveSnapshot((string) $m['package_name'], (string) $m['name']);
            }
        }

        $entries = $this->readRawEntries();
        $changed = false;
        foreach ($entries as $key => $entry) {
            $m = (string) ($entry['model_name'] ?? '');
            if ($m !== '' && in_array($m, $targets, true)) {
                unset($entries[$key]);
                $changed = true;
            }
        }
        if ($changed) {
            $this->writeRawEntries($entries);
        }
    }

    /**
     * Annule une directive modifiée hors Studio (`external:<scope>:<pkg>:<model>:[<target>:]<slug>`)
     * en restaurant sa valeur depuis le snapshot généré ou `git show HEAD:`.
     *
     * @return array<string, mixed>
     * @throws BlException
     */
    protected function revertExternalChange(string $changeKey): array
    {
        $parts = explode(':', $changeKey);
        // entity: external:entity:<pkg>:<model>:<slug> (5 parts)
        // attr/rel: external:attribute:<pkg>:<model>:<target>:<slug> (6 parts)
        if (count($parts) < 5) {
            throw new BlException(__('Clé de modification externe invalide (:key).', ['key' => $changeKey]));
        }
        $scope = $parts[1];
        $pkg = $parts[2];
        $model = $parts[3];
        $targetKey = $scope === 'entity' ? null : ($parts[4] ?? null);
        $slug = $scope === 'entity' ? ($parts[4] ?? '') : ($parts[5] ?? '');

        $baseline = $this->yamlDiffService->loadBaselineDoc($pkg, $model);
        if ($baseline === null || $slug === '') {
            throw new BlException(__('Impossible de restaurer :key : aucune version de référence trouvée.', ['key' => $changeKey]));
        }

        $doc = $this->yamlRepo->readEntityYaml($pkg, $model);
        if ($scope === 'entity') {
            $baseMap = is_array($baseline['entity'] ?? null) ? $baseline['entity'] : [];
            $doc['entity'] = is_array($doc['entity'] ?? null) ? $doc['entity'] : [];
            if (array_key_exists($slug, $baseMap)) {
                $doc['entity'][$slug] = $baseMap[$slug];
            } else {
                unset($doc['entity'][$slug]);
            }
        } else {
            $section = $scope === 'relation' ? 'relations' : 'attributes';
            $baseMap = is_array($baseline[$section][$targetKey] ?? null) ? $baseline[$section][$targetKey] : [];
            $doc[$section] = is_array($doc[$section] ?? null) ? $doc[$section] : [];
            $doc[$section][$targetKey] = is_array($doc[$section][$targetKey] ?? null) ? $doc[$section][$targetKey] : [];
            if (array_key_exists($slug, $baseMap)) {
                $doc[$section][$targetKey][$slug] = $baseMap[$slug];
            } else {
                unset($doc[$section][$targetKey][$slug]);
            }
        }

        $this->yamlRepo->writeEntityYaml($pkg, $model, $doc);

        return $this->getPendingSummary();
    }

    protected function buildChangeKey(string $scope, ?string $pkg, ?string $model, ?string $targetKey, string $slug): string
    {
        if ($scope === 'project') {
            return "project:{$slug}";
        }
        if ($scope === 'entity') {
            return "entity:{$pkg}:{$model}:{$slug}";
        }
        return "{$scope}:{$pkg}:{$model}:{$targetKey}:{$slug}";
    }

    /**
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $index
     * @return array<string, mixed>
     */
    protected function formatChangeForUi(array $entry, array $index): array
    {
        $modelName = (string) ($entry['model_name'] ?? '');
        $targetKey = $entry['target_key'] ?? null;
        $modelEntry = $modelName !== '' ? ($index['models_by_name'][$modelName] ?? null) : null;
        $fieldId = null;
        if ($modelEntry && $targetKey !== null && $targetKey !== '') {
            foreach (($modelEntry['fields'] ?? []) as $f) {
                if (($f['key'] ?? null) === $targetKey) {
                    $fieldId = (int) $f['id'];
                    break;
                }
            }
        }

        return [
            'change_key' => (string) ($entry['change_key'] ?? ''),
            'scope' => (string) ($entry['scope'] ?? 'attribute'),
            'package_name' => $entry['package_name'] ?? null,
            'model_name' => $entry['model_name'] ?? null,
            'model_id' => $modelEntry ? (int) $modelEntry['id'] : null,
            'field_id' => $fieldId,
            'target_key' => $targetKey,
            'slug' => (string) ($entry['slug'] ?? ''),
            'title_fr' => (string) ($entry['title_fr'] ?? ($entry['slug'] ?? '')),
            'is_implemented' => (bool) ($entry['is_implemented'] ?? false),
            'action' => (string) ($entry['action'] ?? 'updated'),
            'can_revert' => true,
            'old_preview' => !empty($entry['had_old_value']) ? $this->previewValue($entry['old_value'] ?? null) : '—',
            'new_preview' => !empty($entry['has_new_value']) ? $this->previewValue($entry['new_value'] ?? null) : '—',
            'updated_at' => (string) ($entry['updated_at'] ?? ''),
        ];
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

    protected function valuesEqual(mixed $a, mixed $b): bool
    {
        if (is_array($a) || is_array($b)) {
            return json_encode($a) === json_encode($b);
        }
        return $a === $b;
    }

    protected function getModelLastGeneratedAt(string $packageName, string $modelName): ?int
    {
        if (!isset($this->gappJsonCache[$packageName])) {
            $path = base_path("modules/{$packageName}/.gapp.json");
            $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
            $this->gappJsonCache[$packageName] = is_array($decoded) ? $decoded : [];
        }
        $raw = $this->gappJsonCache[$packageName]['models'][$modelName]['updated_at'] ?? null;
        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }
        $ts = strtotime($raw);
        return $ts !== false ? $ts : null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function readRawEntries(): array
    {
        $path = $this->getPendingFilePath();
        if (!is_file($path)) {
            return [];
        }
        try {
            $parsed = Yaml::parseFile($path);
            $items = is_array($parsed['entries'] ?? null) ? $parsed['entries'] : [];
            $map = [];
            foreach ($items as $k => $v) {
                if (is_array($v) && !empty($v['change_key'])) {
                    $map[(string) $v['change_key']] = $v;
                } elseif (is_array($v) && is_string($k)) {
                    $map[$k] = $v;
                }
            }
            return $map;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param array<string, array<string, mixed>> $entries
     */
    protected function writeRawEntries(array $entries): void
    {
        $path = $this->getPendingFilePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if ($entries === []) {
            if (is_file($path)) {
                @unlink($path);
            }
            return;
        }
        $body = Yaml::dump(['entries' => $entries], 6, 2, Yaml::DUMP_OBJECT_AS_MAP);
        file_put_contents($path, "# Journal des directives modifiées non encore régénérées (Gapp Studio)\n{$body}");
    }
}
