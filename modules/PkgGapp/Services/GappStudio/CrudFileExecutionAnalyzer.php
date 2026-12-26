<?php

namespace Modules\PkgGapp\Services\GappStudio;

/**
 * Orchestre l'audit d'exécution CRUD (Custom View vs Custom Code, Verrous Base* vs Override développeur).
 */
class CrudFileExecutionAnalyzer
{
    public function __construct(
        private readonly CrudViewExecutionAnalyzer $viewAnalyzer,
        private readonly CrudCodeExecutionAnalyzer $codeAnalyzer,
    ) {
    }

    /**
     * @param array<int, string> $unlockedFiles
     * @param array<int, string> $affichageFiles
     * @param array<int, string> $traitementFiles
     * @return array<string, mixed>
     */
    public function analyzeModelFiles(
        string $pkgName,
        string $modelName,
        string $modelCamel,
        string $moduleDir,
        string $gappMode,
        array $unlockedFiles,
        array $affichageFiles,
        array $traitementFiles
    ): array {
        $unlockedSet = array_flip($unlockedFiles);
        $fileAuditMeta = [];
        $stats = [
            'view_keeps_parent' => 0, 'view_partial_parent' => 0,
            'view_replaces_parent' => 0, 'view_orphan' => 0,
            'code_keeps_parent' => 0, 'code_replaces_methods' => 0,
            'unlocked_view' => 0, 'unlocked_code' => 0,
        ];

        $customViewFiles = $customCodeFiles = $unlockedViewFiles = $unlockedCodeFiles = [];

        foreach ($unlockedFiles as $rel) {
            $isView = str_ends_with(strtolower($rel), '.blade.php');
            if ($isView) {
                $unlockedViewFiles[] = $rel;
                $stats['unlocked_view']++;
            } else {
                $unlockedCodeFiles[] = $rel;
                $stats['unlocked_code']++;
            }
            $fileAuditMeta[$rel] = $this->buildUnlockedMeta($rel, $isView ? 'view' : 'code');
        }

        foreach ($affichageFiles as $rel) {
            if (isset($unlockedSet[$rel])) {
                continue;
            }
            $customViewFiles[] = $rel;
            $meta = $this->viewAnalyzer->analyze($pkgName, $modelCamel, $moduleDir, $gappMode, $rel);
            $fileAuditMeta[$rel] = $meta;
            match ($meta['execution_status']) {
                'executed_with_parent' => $stats['view_keeps_parent']++,
                'partial_parent' => $stats['view_partial_parent']++,
                'replaces_parent' => $stats['view_replaces_parent']++,
                'orphan_not_executed' => $stats['view_orphan']++,
                default => null,
            };
        }

        foreach ($traitementFiles as $rel) {
            if (isset($unlockedSet[$rel])) {
                continue;
            }
            $customCodeFiles[] = $rel;
            $meta = $this->codeAnalyzer->analyze($modelName, $moduleDir, $rel);
            $fileAuditMeta[$rel] = $meta;
            if ($meta['execution_status'] === 'executed_with_parent') {
                $stats['code_keeps_parent']++;
            } else {
                $stats['code_replaces_methods']++;
            }
        }

        return [
            'custom_view_files' => $customViewFiles,
            'custom_view_count' => count($customViewFiles),
            'custom_code_files' => $customCodeFiles,
            'custom_code_count' => count($customCodeFiles),
            'unlocked_view_files' => $unlockedViewFiles,
            'unlocked_code_files' => $unlockedCodeFiles,
            'unlocked_count' => count($unlockedFiles),
            'file_audit_meta' => $fileAuditMeta,
            'execution_stats' => $stats,
            'crud_execution_summary' => $this->buildExecutionSummary($stats, count($customViewFiles), count($customCodeFiles), count($unlockedFiles)),
        ];
    }

    /** @return array<string, mixed> */
    protected function buildUnlockedMeta(string $rel, string $layer): array
    {
        return [
            'layer' => $layer,
            'origin' => 'unlocked_base',
            'execution_status' => 'unlocked_base',
            'parent_behavior' => 'unlocked_base',
            'gapp_changes_executed' => false,
            'badge_label' => __('Lock ouvert'),
            'summary_fr' => __('Verrou Gapp retiré sur ce fichier natif : il s’exécute actuellement, mais gapp make:crud l’ignore (ou l’écrase avec -f).'),
            'details' => ['path' => $rel],
        ];
    }

    /**
     * @param array<string, int> $stats
     * @return array<string, mixed>
     */
    protected function buildExecutionSummary(array $stats, int $viewCount, int $codeCount, int $unlockedCount): array
    {
        if ($viewCount === 0 && $codeCount === 0 && $unlockedCount === 0) {
            return ['status' => 'full_gapp', 'label' => __('100 % Natif Gapp'), 'gapp_parent_executed' => true];
        }
        if ($unlockedCount > 0) {
            return ['status' => 'unlocked_warning', 'label' => __('Verrou Base* ouvert (:count)', ['count' => $unlockedCount]), 'gapp_parent_executed' => false];
        }
        if ($stats['view_replaces_parent'] > 0) {
            return ['status' => 'shadowed_by_custom', 'label' => __('Vue parente remplacée (:count)', ['count' => $stats['view_replaces_parent']]), 'gapp_parent_executed' => false];
        }
        if ($stats['view_partial_parent'] > 0 || $stats['code_replaces_methods'] > 0 || $stats['view_orphan'] > 0) {
            return ['status' => 'partial_gapp', 'label' => __('Parent Gapp partiel'), 'gapp_parent_executed' => true];
        }
        return ['status' => 'full_gapp', 'label' => __('Parent Gapp exécuté'), 'gapp_parent_executed' => true];
    }
}
