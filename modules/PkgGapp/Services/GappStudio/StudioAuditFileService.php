<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Services\CrudCustomizationAnalyzerService;

/**
 * Lecture sécurisée (liste blanche stricte) des fichiers custom/déverrouillés audités pour une entité YAML.
 */
class StudioAuditFileService
{
    private const MAX_BYTES = 524288; // 512 Ko

    public function __construct(
        private readonly CrudCustomizationAnalyzerService $analyzer,
        private readonly YamlGappRepository $yamlRepo,
    ) {
    }

    /**
     * @return array<string, mixed>
     * @throws BlException
     */
    public function readModelAuditFile(int $eModelId, string $relativePath): array
    {
        $modelEntry = $this->yamlRepo->findModelById($eModelId);
        if (!$modelEntry) {
            throw new BlException(__('Entité YAML introuvable (:id).', ['id' => $eModelId]));
        }

        $pkgName = (string) ($modelEntry['package_name'] ?? '');
        if ($pkgName === '') {
            throw new BlException(__('Package associé introuvable pour l\'entité :name.', ['name' => $modelEntry['name']]));
        }

        $normalized = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($normalized === '' || str_contains($normalized, '..')) {
            throw new BlException(__('Chemin de fichier invalide.'));
        }

        $model = $this->yamlRepo->toVirtualEModel($modelEntry);
        $audit = $this->analyzer->inspectModel($model);
        $unlockedFiles = $audit['unlocked_base_files'] ?? [];
        $affichageFiles = $audit['affichage_files'] ?? [];
        $traitementFiles = $audit['traitement_files'] ?? [];
        $allowedFiles = array_values(array_unique(array_merge($affichageFiles, $traitementFiles, $unlockedFiles)));

        if (!in_array($normalized, $allowedFiles, true)) {
            throw new BlException(__("Ce fichier ne fait pas partie des fichiers audités du modèle :name.", ['name' => $model->name]));
        }

        $moduleRoot = realpath(base_path("modules/{$pkgName}"));
        $realFile = realpath(base_path("modules/{$pkgName}/{$normalized}"));

        if ($moduleRoot === false || $realFile === false || !is_file($realFile)) {
            throw new BlException(__('Fichier introuvable sur le disque.'));
        }

        $moduleRootPrefix = rtrim($moduleRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($realFile, $moduleRootPrefix)) {
            throw new BlException(__('Accès fichier hors du périmètre autorisé.'));
        }

        $sizeBytes = (int) (filesize($realFile) ?: 0);
        $raw = file_get_contents($realFile, false, null, 0, self::MAX_BYTES + 1);
        if ($raw === false) {
            throw new BlException(__('Impossible de lire le fichier demandé.'));
        }

        $truncated = strlen($raw) > self::MAX_BYTES;
        if ($truncated) {
            $raw = substr($raw, 0, self::MAX_BYTES);
        }

        $content = str_replace(["\r\n", "\r"], "\n", $raw);
        $linesCount = $content === '' ? 0 : (substr_count($content, "\n") + 1);

        $isUnlocked = in_array($normalized, $unlockedFiles, true);
        $category = $isUnlocked
            ? 'unlocked'
            : (in_array($normalized, $affichageFiles, true) ? 'affichage' : 'traitement');
        $validationMeta = !$isUnlocked
            ? ($audit['validated_files_meta'][$normalized] ?? $this->analyzer->extractValidatedCustomMetadata($content))
            : null;

        return [
            'path' => $normalized,
            'full_relative_path' => "modules/{$pkgName}/{$normalized}",
            'basename' => basename($normalized),
            'category' => $category,
            'is_unlocked_base' => $isUnlocked,
            'is_custom_validated' => (bool) ($validationMeta['validated'] ?? false),
            'validation_date' => $validationMeta['date'] ?? null,
            'validation_reason' => $validationMeta['reason'] ?? null,
            'audit_meta' => $audit['file_audit_meta'][$normalized] ?? null,
            'language' => $this->detectLanguage($normalized),
            'lines_count' => $linesCount,
            'size_bytes' => $sizeBytes,
            'updated_at' => date('Y-m-d H:i', (int) (filemtime($realFile) ?: time())),
            'truncated' => $truncated,
            'content' => $content,
        ];
    }

    protected function detectLanguage(string $path): string
    {
        $lower = strtolower($path);
        if (str_ends_with($lower, '.blade.php')) {
            return 'blade';
        }
        if (str_ends_with($lower, '.php')) {
            return 'php';
        }
        if (str_ends_with($lower, '.js')) {
            return 'js';
        }
        if (str_ends_with($lower, '.css')) {
            return 'css';
        }
        if (str_ends_with($lower, '.json')) {
            return 'json';
        }

        return 'text';
    }
}
