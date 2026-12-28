<?php

namespace Modules\PkgGapp\Services\VsDirectives;

use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Services\GappEntityService;

/**
 * Audit lecture seule des fichiers Laravel générés (`Custom View`, `Custom Code`, verrous `Base*`)
 * pour une entité identifiée via `GappEntityService` (zéro dépendance à `Services/GappStudio/`).
 */
class CrudCustomizationAuditService
{
    public function __construct(
        private readonly GappEntityService $entityService,
    ) {
    }

    /**
     * Inspecte sur disque les vues custom, surcharges PHP et verrous Base* d'une entité.
     *
     * @return array<string, mixed>
     */
    public function inspectEntity(int $entityId): array
    {
        $entity = $this->entityService->find($entityId);
        if (!$entity) {
            throw new BlException(__('Entité introuvable (:id).', ['id' => $entityId]));
        }

        $pkg = (string) ($entity['package_name'] ?? '');
        $name = (string) ($entity['name'] ?? '');
        $camel = Str::camel($name);
        $moduleDir = base_path("modules/{$pkg}");

        $files = [];
        $customViewCount = 0;
        $customCodeCount = 0;
        $unlockedCount = 0;
        $replacesParentCount = 0;

        // 1. Vues custom Blade
        $customViewsDir = "{$moduleDir}/resources/views/{$camel}/custom";
        if (is_dir($customViewsDir)) {
            foreach ($this->listFilesRecursive($customViewsDir) as $absPath) {
                if (!str_ends_with($absPath, '.blade.php')) {
                    continue;
                }
                $content = (string) @file_get_contents($absPath);
                if ($this->isEmptyStubView($content)) {
                    continue;
                }
                $rel = $this->toRelativeModulePath($moduleDir, $absPath);
                $validated = str_contains($content, '@gapp-custom-validated');
                $replacesParent = $this->viewReplacesParent($rel, $content);
                if ($replacesParent) {
                    $replacesParentCount++;
                }
                $customViewCount++;
                $files[] = [
                    'path' => $rel,
                    'basename' => basename($absPath),
                    'category' => 'affichage',
                    'lang' => 'Blade',
                    'validated' => $validated,
                    'replaces_parent' => $replacesParent,
                    'badge_label' => $replacesParent ? 'Remplace parent' : 'Garde parent',
                ];
            }
        }

        // 2. Classes PHP applicatives (Service, Controller, Request)
        $phpCandidates = [
            "Services/{$name}Service.php",
            "Controllers/{$name}Controller.php",
            "App/Requests/{$name}Request.php",
        ];
        foreach ($phpCandidates as $rel) {
            $abs = "{$moduleDir}/{$rel}";
            if (!is_file($abs)) {
                continue;
            }
            $content = (string) @file_get_contents($abs);
            if (!$this->hasCustomPhpLogic($content)) {
                continue;
            }
            $customCodeCount++;
            $files[] = [
                'path' => $rel,
                'basename' => basename($abs),
                'category' => 'traitement',
                'lang' => 'PHP',
                'validated' => str_contains($content, '@gapp-custom-validated'),
                'replaces_parent' => false,
                'badge_label' => 'Override + Base*',
            ];
        }

        // 3. Vérification des verrous `// Gapp v3` sur fichiers Base*
        $baseCandidates = [
            "Services/Base/Base{$name}Service.php",
            "Controllers/Base/Base{$name}Controller.php",
            "App/Requests/Base/Base{$name}Request.php",
        ];
        foreach ($baseCandidates as $rel) {
            $abs = "{$moduleDir}/{$rel}";
            if (!is_file($abs)) {
                continue;
            }
            $head = (string) @file_get_contents($abs, false, null, 0, 200);
            if (!str_contains($head, '// Gapp v3')) {
                $unlockedCount++;
                $files[] = [
                    'path' => $rel,
                    'basename' => basename($abs),
                    'category' => 'unlocked',
                    'lang' => 'PHP',
                    'validated' => false,
                    'replaces_parent' => true,
                    'badge_label' => 'Lock Base* ouvert',
                ];
            }
        }

        $gappVersion = '—';
        $metaJson = "{$moduleDir}/.gapp.json";
        if (is_file($metaJson)) {
            $decoded = json_decode((string) @file_get_contents($metaJson), true);
            $gappVersion = (string) ($decoded['version'] ?? $decoded['gappVersion'] ?? '—');
        }

        $status = $unlockedCount > 0
            ? 'unlocked_warning'
            : ($replacesParentCount > 0 ? 'shadowed_by_custom' : 'native_executed');

        return [
            'gapp_version' => $gappVersion,
            'custom_view_count' => $customViewCount,
            'custom_code_count' => $customCodeCount,
            'unlocked_count' => $unlockedCount,
            'parent_executed' => $replacesParentCount === 0 && $unlockedCount === 0,
            'status' => $status,
            'status_label' => match ($status) {
                'unlocked_warning' => 'Verrou Base* ouvert',
                'shadowed_by_custom' => 'Vue parente remplacée',
                default => 'Parent Gapp exécuté',
            },
            'files' => $files,
        ];
    }

    /**
     * Lit en lecture seule un fichier audité appartenant strictement à la liste blanche de l'entité.
     *
     * @return array<string, mixed>
     */
    public function readAuditFile(int $entityId, string $relativePath): array
    {
        $entity = $this->entityService->find($entityId);
        if (!$entity) {
            throw new BlException(__('Entité introuvable (:id).', ['id' => $entityId]));
        }

        $audit = $this->inspectEntity($entityId);
        $allowed = collect($audit['files'])->firstWhere('path', $relativePath);
        if (!$allowed) {
            throw new BlException(__('Fichier non autorisé ou absent de l\'audit.'));
        }

        $pkg = (string) $entity['package_name'];
        $absPath = base_path("modules/{$pkg}/{$relativePath}");
        if (!is_file($absPath)) {
            throw new BlException(__('Fichier introuvable sur disque.'));
        }

        $raw = (string) file_get_contents($absPath);
        $truncated = strlen($raw) > 524288;
        if ($truncated) {
            $raw = substr($raw, 0, 524288);
        }

        return [
            'path' => $relativePath,
            'full_relative_path' => "modules/{$pkg}/{$relativePath}",
            'category' => $allowed['category'],
            'lang' => $allowed['lang'],
            'badge_label' => $allowed['badge_label'],
            'validated' => $allowed['validated'],
            'replaces_parent' => $allowed['replaces_parent'],
            'lines_count' => substr_count($raw, "\n") + 1,
            'size_bytes' => filesize($absPath) ?: strlen($raw),
            'truncated' => $truncated,
            'content' => $raw,
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function listFilesRecursive(string $dir): array
    {
        $out = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $fileInfo) {
            if ($fileInfo->isFile()) {
                $out[] = $fileInfo->getPathname();
            }
        }
        sort($out);

        return $out;
    }

    protected function toRelativeModulePath(string $moduleDir, string $absPath): string
    {
        $normMod = str_replace('\\', '/', rtrim($moduleDir, '\\/')) . '/';
        $normAbs = str_replace('\\', '/', $absPath);

        return str_starts_with($normAbs, $normMod) ? substr($normAbs, strlen($normMod)) : basename($absPath);
    }

    protected function isEmptyStubView(string $content): bool
    {
        $trimmed = trim(preg_replace('/\{\{--.*?--\}\}/s', '', $content) ?? '');
        if ($trimmed === '') {
            return true;
        }
        $lines = array_values(array_filter(array_map('trim', explode("\n", $trimmed))));

        return count($lines) === 1 && str_starts_with($lines[0], '@extends(');
    }

    protected function viewReplacesParent(string $relPath, string $content): bool
    {
        if (str_contains($relPath, '/custom/slots/') || str_contains($relPath, '/custom/columns/') || str_contains($relPath, '/custom/fields/') || str_contains($relPath, '/custom/blocks/')) {
            return false;
        }

        return !str_contains($content, '@extends(') && !str_contains($content, '@parent');
    }

    protected function hasCustomPhpLogic(string $content): bool
    {
        return (bool) preg_match('/function\s+[a-zA-Z0-9_]+\s*\(|protected\s+\$|public\s+const\s+/', $content);
    }
}
