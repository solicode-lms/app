<?php

namespace Modules\PkgGapp\Services;

use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Models\EPackage;

/**
 * Analyse en lecture seule les fichiers réels d'un module Gapp (version, mode, verrous, customisations).
 */
class CrudCustomizationAnalyzerService
{
    /** @var array<string, array<string, mixed>> */
    protected array $modelCache = [];

    /** @var array<int, array<string, mixed>> */
    protected array $packageCache = [];

    /** @var array<string, array<string, mixed>|null> */
    protected array $gappJsonCache = [];

    /** @return array<string, mixed> */
    public function inspectModel(EModel $model): array
    {
        $model->loadMissing('ePackage');
        $pkgName = (string) ($model->ePackage?->name ?? '');
        $modelName = (string) $model->name;
        $cacheKey = "{$pkgName}::{$modelName}";
        if (isset($this->modelCache[$cacheKey])) {
            return $this->modelCache[$cacheKey];
        }
        $moduleDir = $pkgName !== '' ? base_path("modules/{$pkgName}") : '';
        if ($pkgName === '' || $modelName === '' || !is_dir($moduleDir)) {
            return $this->modelCache[$cacheKey] = [
                'gapp_version' => null, 'gapp_mode' => 'NONE',
                'affichage_custom' => false, 'affichage_count' => 0, 'affichage_files' => [],
                'traitement_custom' => false, 'traitement_count' => 0, 'traitement_files' => [],
                'unlocked_base_files' => [],
            ];
        }
        $modelCamel = lcfirst($modelName);
        $modelMeta = $this->readGappJson($pkgName)['models'][$modelName] ?? null;
        $gappVersion = is_array($modelMeta) ? ($modelMeta['version'] ?? null) : null;
        $gappMode = $this->resolveGappMode($moduleDir, $modelCamel, is_array($modelMeta) ? $modelMeta : null);
        $unlocked = $affichage = $traitement = [];
        $this->inspectBaseLocks($moduleDir, $modelName, $modelCamel, $gappMode, $unlocked, $affichage, $traitement);
        $this->inspectCustomViews($moduleDir, $modelCamel, $affichage);
        $this->inspectCustomPhp($moduleDir, $modelName, $traitement);
        $affichage = array_values(array_unique($affichage));
        $traitement = array_values(array_unique($traitement));
        return $this->modelCache[$cacheKey] = [
            'gapp_version' => $gappVersion, 'gapp_mode' => $gappMode,
            'affichage_custom' => count($affichage) > 0, 'affichage_count' => count($affichage), 'affichage_files' => $affichage,
            'traitement_custom' => count($traitement) > 0, 'traitement_count' => count($traitement), 'traitement_files' => $traitement,
            'unlocked_base_files' => array_values(array_unique($unlocked)),
        ];
    }

    /** @return array<string, mixed> */
    public function inspectPackage(EPackage $pkg): array
    {
        $pkgId = (int) $pkg->id;
        if ($pkgId > 0 && isset($this->packageCache[$pkgId])) {
            return $this->packageCache[$pkgId];
        }
        $pkg->loadMissing('eModels.ePackage');
        $v3 = $v1 = $aff = $trt = 0;
        $versions = [];
        foreach ($pkg->eModels as $model) {
            $info = $this->inspectModel($model);
            $v3 += $info['gapp_mode'] === 'V3' ? 1 : 0;
            $v1 += $info['gapp_mode'] === 'V1' ? 1 : 0;
            $aff += $info['affichage_custom'] ? 1 : 0;
            $trt += $info['traitement_custom'] ? 1 : 0;
            if (!empty($info['gapp_version'])) {
                $versions[] = (string) $info['gapp_version'];
            }
        }
        usort($versions, 'version_compare');
        $result = [
            'gapp_version' => !empty($versions) ? end($versions) : null, 'models_count' => $pkg->eModels->count(),
            'v3_count' => $v3, 'v1_count' => $v1, 'affichage_custom_count' => $aff, 'traitement_custom_count' => $trt,
        ];
        return $pkgId > 0 ? ($this->packageCache[$pkgId] = $result) : $result;
    }

    /**
     * Détecte si un champ EDataField possède des fichiers UI custom ou métadonnées de tableau dédiées.
     *
     * @return array<string, mixed>
     */
    public function inspectFieldCustomization(EDataField $field): array
    {
        $field->loadMissing('eModel.ePackage', 'eMetadata.eMetadataDefinition');
        $pkgName = (string) ($field->eModel?->ePackage?->name ?? '');
        $modelName = (string) ($field->eModel?->name ?? '');
        $fieldName = (string) $field->name;
        $files = [];

        if ($pkgName !== '' && $modelName !== '' && $fieldName !== '') {
            $modelCamel = lcfirst($modelName);
            foreach (['columns', 'fields'] as $folder) {
                $rel = "resources/views/{$modelCamel}/custom/{$folder}/{$fieldName}.blade.php";
                if (is_file(base_path("modules/{$pkgName}/{$rel}"))) {
                    $files[] = $rel;
                }
            }
        }

        $metadataKeys = [];
        foreach ($field->eMetadata as $meta) {
            $ref = (string) ($meta->eMetadataDefinition?->reference ?? '');
            if (in_array($ref, ['viewTableCustomView', 'viewTableFieldGroup', 'viewTableFieldOrder'], true)) {
                $metadataKeys[] = $ref;
            }
        }
        $metadataKeys = array_values(array_unique($metadataKeys));

        return [
            'has_custom' => count($files) > 0 || count($metadataKeys) > 0,
            'files' => $files,
            'metadata_keys' => $metadataKeys,
        ];
    }

    protected function readGappJson(string $pkgName): ?array
    {
        if (array_key_exists($pkgName, $this->gappJsonCache)) {
            return $this->gappJsonCache[$pkgName];
        }
        $path = base_path("modules/{$pkgName}/.gapp.json");
        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return $this->gappJsonCache[$pkgName] = is_array($decoded) ? $decoded : null;
    }

    protected function resolveGappMode(string $moduleDir, string $modelCamel, ?array $modelMeta): string
    {
        $mode = strtoupper((string) ($modelMeta['mode'] ?? ''));
        if (in_array($mode, ['V3', 'V1', 'NONE'], true)) {
            return $mode;
        }
        foreach (['_index.blade.php', 'index.blade.php'] as $view) {
            $path = "{$moduleDir}/resources/views/{$modelCamel}/{$view}";
            if (is_file($path)) {
                return str_contains((string) file_get_contents($path), '{{-- Gapp v3 --}}') ? 'V3' : 'V1';
            }
        }

        return 'NONE';
    }

    protected function inspectBaseLocks(string $dir, string $model, string $camel, string $mode, array &$unlocked, array &$aff, array &$trt): void
    {
        $phpBase = [
            "Models/Base/Base{$model}.php", "Services/Base/Base{$model}Service.php",
            "Controllers/Base/Base{$model}Controller.php", "App/Requests/Base/Base{$model}Request.php",
            "Routes/{$model}Route.php",
        ];
        foreach ($phpBase as $rel) {
            $full = "{$dir}/{$rel}";
            if (is_file($full) && !$this->hasLockMarker((string) file_get_contents($full), $mode, false)) {
                $unlocked[] = $rel;
                $trt[] = $rel;
            }
        }
        foreach (['index', '_index', '_table', '_fields', '_show', '_widgets'] as $view) {
            $rel = "resources/views/{$camel}/{$view}.blade.php";
            $full = "{$dir}/{$rel}";
            if (is_file($full) && !$this->hasLockMarker((string) file_get_contents($full), $mode, true)) {
                $unlocked[] = $rel;
                $aff[] = $rel;
            }
        }
    }

    protected function hasLockMarker(string $content, string $mode, bool $isBlade): bool
    {
        $v3 = $isBlade ? str_contains($content, '{{-- Gapp v3 --}}') : str_contains($content, '// Gapp v3');

        return $mode === 'V3' ? $v3 : ($v3 || str_contains($content, 'ESSARRAJ Fouad'));
    }

    protected function inspectCustomViews(string $dir, string $camel, array &$aff): void
    {
        foreach (['index', '_index', '_table', '_fields', '_show', '_widgets'] as $view) {
            $rel = "resources/views/{$camel}/custom/{$view}.blade.php";
            $full = "{$dir}/{$rel}";
            if (is_file($full) && !$this->isExtendsStubOnly((string) file_get_contents($full))) {
                $aff[] = $rel;
            }
        }
        foreach (['columns', 'fields', 'forms', 'actions'] as $sub) {
            foreach (glob("{$dir}/resources/views/{$camel}/custom/{$sub}/*.blade.php") ?: [] as $file) {
                $base = basename($file);
                if ($base !== '.gitkeep') {
                    $aff[] = "resources/views/{$camel}/custom/{$sub}/{$base}";
                }
            }
        }
    }

    protected function isExtendsStubOnly(string $content): bool
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $content) ?: []), static fn ($l) => $l !== ''));

        return count($lines) === 0 || (count($lines) === 1 && str_starts_with($lines[0], '@extends('));
    }

    protected function inspectCustomPhp(string $dir, string $model, array &$trt): void
    {
        $candidates = [
            "Services/{$model}Service.php", "Controllers/{$model}Controller.php",
            "App/Requests/{$model}Request.php", "App/Exports/{$model}Export.php",
            "App/Imports/{$model}Import.php", "Models/{$model}.php",
        ];
        foreach ($candidates as $rel) {
            $full = "{$dir}/{$rel}";
            if (is_file($full) && $this->hasCustomPhpClassCode((string) file_get_contents($full))) {
                $trt[] = $rel;
            }
        }
        foreach (glob("{$dir}/Services/Traits/{$model}/*.php") ?: [] as $file) {
            $base = basename($file);
            if ($base !== '.gitkeep') {
                $trt[] = "Services/Traits/{$model}/{$base}";
            }
        }
        $routeCustom = "Routes/{$model}Route.custom.php";
        if (is_file("{$dir}/{$routeCustom}") && $this->hasNonEmptyPhpTokens((string) file_get_contents("{$dir}/{$routeCustom}"))) {
            $trt[] = $routeCustom;
        }
    }

    protected function hasCustomPhpClassCode(string $content): bool
    {
        $inHeader = $inBody = $skip = false;
        $depth = 0;
        $buf = '';
        foreach (token_get_all($content) as $token) {
            $id = is_array($token) ? $token[0] : null;
            $text = is_array($token) ? $token[1] : $token;
            if (in_array($id, [T_OPEN_TAG, T_CLOSE_TAG, T_COMMENT, T_DOC_COMMENT, T_WHITESPACE], true)) {
                $buf .= ($inBody && $id === T_WHITESPACE) ? ' ' : '';
                continue;
            }
            if (!$inBody) {
                if ($skip) {
                    $skip = $text !== ';';
                } elseif (in_array($id, [T_NAMESPACE, T_USE], true)) {
                    $skip = true;
                } elseif ($id === T_CLASS) {
                    $inHeader = true;
                } elseif ($inHeader && $text === '{') {
                    $inHeader = false;
                    $inBody = true;
                    $depth = 1;
                } elseif (!$inHeader) {
                    $buf .= $text;
                }
                continue;
            }
            $depth += $text === '{' ? 1 : ($text === '}' ? -1 : 0);
            if ($depth === 0) {
                $inBody = false;
                continue;
            }
            $buf .= $text;
        }
        $norm = trim((string) preg_replace('/\s+/', ' ', $buf));
        $norm = trim((string) preg_replace('/protected\s+bool\s+\$allowReferenceUpdate\s*=\s*false\s*;/', '', $norm));
        return $norm !== '';
    }

    protected function hasNonEmptyPhpTokens(string $content): bool
    {
        foreach (token_get_all($content) as $token) {
            if (!in_array(is_array($token) ? $token[0] : null, [T_OPEN_TAG, T_CLOSE_TAG, T_COMMENT, T_DOC_COMMENT, T_WHITESPACE], true)) {
                return true;
            }
        }
        return false;
    }
}
