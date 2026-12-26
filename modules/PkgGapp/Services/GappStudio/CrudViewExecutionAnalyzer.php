<?php

namespace Modules\PkgGapp\Services\GappStudio;

/**
 * Analyse en lecture seule des fichiers Blade personnalisés d'un EModel
 * (garde du parent vs remplacement partiel/total vs partiel V1 non exécuté).
 */
class CrudViewExecutionAnalyzer
{
    /** @var array<string, string> */
    protected array $moduleContentCache = [];

    /** @return array<string, mixed> */
    public function analyze(string $pkgName, string $modelCamel, string $moduleDir, string $gappMode, string $rel): array
    {
        $fullPath = "{$moduleDir}/{$rel}";
        $content = is_file($fullPath) ? (string) file_get_contents($fullPath) : '';

        $prefix = "resources/views/{$modelCamel}/custom/";
        $subPath = str_starts_with($rel, $prefix) ? substr($rel, strlen($prefix)) : basename($rel);

        if (str_contains($subPath, '/') || $subPath === '_secondary_actions.blade.php') {
            return $this->analyzePartial($pkgName, $modelCamel, $moduleDir, $gappMode, $subPath);
        }

        $baseViewName = pathinfo(basename($subPath, '.blade.php'), PATHINFO_FILENAME);
        $expectedParent = "{$pkgName}::{$modelCamel}.{$baseViewName}";

        $extendsTarget = null;
        if (preg_match('/@extends\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $content, $m)) {
            $extendsTarget = trim((string) $m[1]);
        }

        preg_match_all('/@section\s*\(\s*[\'"]([^\'"]+)[\'"]/', $content, $secMatches);
        $sections = array_values(array_unique($secMatches[1] ?? []));
        $hasParentDirective = str_contains($content, '@parent');

        $rootSections = [
            "{$modelCamel}-index",
            "{$modelCamel}-table",
            "{$modelCamel}-form",
            "{$modelCamel}-show",
            "{$modelCamel}-widgets",
            'content',
        ];
        $replacedRoot = [];
        $hookSections = [];
        $subSections = [];

        foreach ($sections as $sec) {
            if (str_ends_with($sec, '-actions-secondary') || str_ends_with($sec, '-actions')) {
                $hookSections[] = $sec;
            } elseif (in_array($sec, $rootSections, true)) {
                $replacedRoot[] = $sec;
            } else {
                $subSections[] = $sec;
            }
        }

        if ($extendsTarget !== $expectedParent) {
            return [
                'layer' => 'view',
                'origin' => 'custom_override',
                'execution_status' => 'replaces_parent',
                'parent_behavior' => 'replaces_parent',
                'gapp_changes_executed' => false,
                'badge_label' => __('Remplace parent'),
                'summary_fr' => $extendsTarget
                    ? __('Étend « :target » au lieu de la vue Gapp : le parent Gapp n’est pas exécuté.', ['target' => $extendsTarget])
                    : __('Aucun @extends vers le parent Gapp : cette vue remplace 100 % du parent et ignore les futures générations.'),
                'details' => [
                    'extends' => $extendsTarget,
                    'expected_parent' => $expectedParent,
                    'has_parent_directive' => $hasParentDirective,
                    'overridden_sections' => $sections,
                    'replaced_root_sections' => $replacedRoot,
                    'is_hook_partial' => false,
                    'is_referenced' => true,
                ],
            ];
        }

        if ($hasParentDirective || (empty($replacedRoot) && empty($subSections) && !empty($hookSections))) {
            return [
                'layer' => 'view',
                'origin' => 'custom_override',
                'execution_status' => 'executed_with_parent',
                'parent_behavior' => 'keeps_parent',
                'gapp_changes_executed' => true,
                'badge_label' => __('Garde parent'),
                'summary_fr' => $hasParentDirective
                    ? __('Étend le parent Gapp avec @parent : le CRUD généré continue de s’exécuter avec cet ajout.')
                    : __('Injecte uniquement des sections hooks (:hooks) : la vue parente Gapp reste exécutée à 100 %.', ['hooks' => implode(', ', $hookSections)]),
                'details' => [
                    'extends' => $extendsTarget,
                    'expected_parent' => $expectedParent,
                    'has_parent_directive' => $hasParentDirective,
                    'overridden_sections' => $sections,
                    'replaced_root_sections' => [],
                    'is_hook_partial' => !empty($hookSections) && empty($replacedRoot),
                    'is_referenced' => true,
                ],
            ];
        }

        if (empty($replacedRoot) && !empty($subSections)) {
            return [
                'layer' => 'view',
                'origin' => 'custom_override',
                'execution_status' => 'partial_parent',
                'parent_behavior' => 'partial_parent',
                'gapp_changes_executed' => true,
                'badge_label' => __('Partiel parent'),
                'summary_fr' => __('Garde l’enveloppe parente (@extends) mais remplace la sous-section :sec sans @parent : les mises à jour Gapp hors de :sec s’exécutent.', ['sec' => implode(', ', $subSections)]),
                'details' => [
                    'extends' => $extendsTarget,
                    'expected_parent' => $expectedParent,
                    'has_parent_directive' => false,
                    'overridden_sections' => $sections,
                    'replaced_root_sections' => $subSections,
                    'is_hook_partial' => false,
                    'is_referenced' => true,
                ],
            ];
        }

        return [
            'layer' => 'view',
            'origin' => 'custom_override',
            'execution_status' => 'replaces_parent',
            'parent_behavior' => 'replaces_parent',
            'gapp_changes_executed' => false,
            'badge_label' => __('Remplace parent'),
            'summary_fr' => __('Étend « :parent » mais redéfinit la section racine (:sec) sans @parent : le contenu parent généré par Gapp est court-circuité.', [
                'parent' => $expectedParent,
                'sec' => implode(', ', $replacedRoot ?: $sections),
            ]),
            'details' => [
                'extends' => $extendsTarget,
                'expected_parent' => $expectedParent,
                'has_parent_directive' => false,
                'overridden_sections' => $sections,
                'replaced_root_sections' => $replacedRoot,
                'is_hook_partial' => false,
                'is_referenced' => true,
            ],
        ];
    }

    /** @return array<string, mixed> */
    protected function analyzePartial(string $pkgName, string $modelCamel, string $moduleDir, string $gappMode, string $subPath): array
    {
        $noExt = preg_replace('/\.blade\.php$/', '', $subPath) ?? $subPath;
        $dotSub = str_replace('/', '.', $noExt);
        $viewRef = "{$pkgName}::{$modelCamel}.custom.{$dotSub}";
        $moduleContent = $this->getModuleTextContent($pkgName, $moduleDir);

        $isReferenced = str_contains($moduleContent, $viewRef)
            || ($subPath === '_secondary_actions.blade.php' && str_contains($moduleContent, '.custom._secondary_actions'));

        if (!$isReferenced && $gappMode === 'V1') {
            $pair = $this->readViewPair($moduleDir, $modelCamel);
            if (str_starts_with($subPath, 'fields/') && str_contains($pair, '<x-field')) {
                $isReferenced = true;
            } elseif (str_starts_with($subPath, 'forms/') && str_contains($pair, '<x-form-field')) {
                $isReferenced = true;
            } elseif (str_starts_with($subPath, 'actions/') && str_contains($pair, '<x-action-button')) {
                $isReferenced = true;
            }
        }

        if ($isReferenced) {
            return [
                'layer' => 'view',
                'origin' => 'custom_override',
                'execution_status' => 'executed_with_parent',
                'parent_behavior' => 'keeps_parent',
                'gapp_changes_executed' => true,
                'badge_label' => __('Garde parent'),
                'summary_fr' => __('Partiel inclus directement par la vue parente Gapp (:ref) : le parent reste actif et ce partiel est exécuté.', ['ref' => $viewRef]),
                'details' => [
                    'extends' => null, 'has_parent_directive' => false,
                    'overridden_sections' => [], 'replaced_root_sections' => [],
                    'is_hook_partial' => true, 'is_referenced' => true,
                ],
            ];
        }

        return [
            'layer' => 'view',
            'origin' => 'custom_override',
            'execution_status' => 'orphan_not_executed',
            'parent_behavior' => 'not_referenced',
            'gapp_changes_executed' => null,
            'badge_label' => __('Non exécuté V3'),
            'summary_fr' => __('Partiel non référencé dans le module :pkg (:mode) — vestige V1 probable qui ne s’exécute plus à l’écran.', [
                'pkg' => $pkgName,
                'mode' => $gappMode,
            ]),
            'details' => [
                'extends' => null, 'has_parent_directive' => false,
                'overridden_sections' => [], 'replaced_root_sections' => [],
                'is_hook_partial' => true, 'is_referenced' => false,
            ],
        ];
    }

    protected function getModuleTextContent(string $pkgName, string $moduleDir): string
    {
        if (isset($this->moduleContentCache[$pkgName])) {
            return $this->moduleContentCache[$pkgName];
        }

        $buf = '';
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($moduleDir));
        foreach ($iterator as $file) {
            if (!$file->isFile() || !preg_match('/\.(php|blade\.php)$/', $file->getFilename())) {
                continue;
            }
            $norm = str_replace('\\', '/', $file->getPathname());
            if (preg_match('#/custom/(columns|fields|forms|actions)/#', $norm)) {
                continue;
            }
            $buf .= "\n" . (string) file_get_contents($file->getPathname());
        }

        return $this->moduleContentCache[$pkgName] = $buf;
    }

    protected function readViewPair(string $moduleDir, string $modelCamel): string
    {
        $buf = '';
        foreach (['_table', '_fields', '_show', 'custom/_table', 'custom/_fields', 'custom/_show'] as $v) {
            $p = "{$moduleDir}/resources/views/{$modelCamel}/{$v}.blade.php";
            if (is_file($p)) {
                $buf .= "\n" . (string) file_get_contents($p);
            }
        }
        return $buf;
    }
}
