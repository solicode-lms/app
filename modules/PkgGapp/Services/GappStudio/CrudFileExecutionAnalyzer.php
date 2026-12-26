<?php

namespace Modules\PkgGapp\Services\GappStudio;

/**
 * Inspecte en lecture seule chaque fichier personnalisé ou déverrouillé d'un EModel
 * pour distinguer Custom View vs Custom Code, Lock retiré vs Override normal,
 * et si les évolutions/méthodes Gapp du CRUD s'exécutent encore.
 */
class CrudFileExecutionAnalyzer
{
    /** Méthodes cœur CRUD générées/héritées (Base* / CrudController / Base3Service / FormRequest). */
    private const CORE_BASE_METHODS = [
        'index', 'create', 'store', 'show', 'edit', 'update', 'destroy',
        'bulkdelete', 'bulkupdate', 'getdata', 'datacalcul', 'patchinline',
        'updateattributes', 'all', 'allforselect', 'allquery', 'paginatestateless',
        'find', 'serializeitem', 'filter', 'getindexstats', 'getrelationssummary',
        'rules', 'authorize', 'messages', 'headings', 'map', 'collection', 'model',
    ];

    /** @var array<string, string> */
    protected array $moduleContentCache = [];

    /** @var array<string, array<string, bool>> */
    protected array $classMethodsCache = [];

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
            'view_keeps_parent' => 0,
            'view_partial_parent' => 0,
            'view_replaces_parent' => 0,
            'view_orphan' => 0,
            'code_keeps_parent' => 0,
            'code_replaces_methods' => 0,
            'unlocked_view' => 0,
            'unlocked_code' => 0,
        ];

        $customViewFiles = [];
        $customCodeFiles = [];
        $unlockedViewFiles = [];
        $unlockedCodeFiles = [];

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
            $meta = $this->analyzeCustomViewFile($pkgName, $modelCamel, $moduleDir, $gappMode, $rel);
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
            $meta = $this->analyzeCustomPhpFile($pkgName, $modelName, $moduleDir, $rel);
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
            'details' => [
                'path' => $rel,
            ],
        ];
    }

    /** @return array<string, mixed> */
    protected function analyzeCustomViewFile(string $pkgName, string $modelCamel, string $moduleDir, string $gappMode, string $rel): array
    {
        $fullPath = "{$moduleDir}/{$rel}";
        $content = is_file($fullPath) ? (string) file_get_contents($fullPath) : '';

        $prefix = "resources/views/{$modelCamel}/custom/";
        $subPath = str_starts_with($rel, $prefix) ? substr($rel, strlen($prefix)) : basename($rel);

        // Cas 1 : Sous-partiels (columns, fields, forms, actions) ou _secondary_actions
        if (str_contains($subPath, '/') || $subPath === '_secondary_actions.blade.php') {
            return $this->analyzePartialView($pkgName, $modelCamel, $moduleDir, $gappMode, $subPath, $content);
        }

        // Cas 2 : Vues principales surchargées (index, _index, _table, _fields, _show, _widgets)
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

        $extendsGappParent = $extendsTarget === $expectedParent;

        if (!$extendsGappParent) {
            return [
                'layer' => 'view',
                'origin' => 'custom_override',
                'execution_status' => 'replaces_parent',
                'parent_behavior' => 'replaces_parent',
                'gapp_changes_executed' => false,
                'badge_label' => __('Remplace parent'),
                'summary_fr' => $extendsTarget
                    ? __('Étend « :target » au lieu de la vue Gapp : le parent Gapp n’est pas exécuté.', ['target' => $extendsTarget])
                    : __('Aucun @extends vers le parent Gapp : cette vue remplace 100 % du parent et ignore les futures générations.', []),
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

        // @extends pointe vers la vue parente Gapp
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
    protected function analyzePartialView(string $pkgName, string $modelCamel, string $moduleDir, string $gappMode, string $subPath, string $content): array
    {
        $noExt = preg_replace('/\.blade\.php$/', '', $subPath) ?? $subPath;
        $dotSub = str_replace('/', '.', $noExt);
        $viewRef = "{$pkgName}::{$modelCamel}.custom.{$dotSub}";
        $moduleContent = $this->getModuleTextContent($pkgName, $moduleDir);

        $isReferenced = str_contains($moduleContent, $viewRef)
            || ($subPath === '_secondary_actions.blade.php' && str_contains($moduleContent, '.custom._secondary_actions'));

        if (!$isReferenced && $gappMode === 'V1') {
            $tableOrFields = $this->readViewPair($moduleDir, $modelCamel);
            if (str_starts_with($subPath, 'fields/') && str_contains($tableOrFields, '<x-field')) {
                $isReferenced = true;
            } elseif (str_starts_with($subPath, 'forms/') && str_contains($tableOrFields, '<x-form-field')) {
                $isReferenced = true;
            } elseif (str_starts_with($subPath, 'actions/') && str_contains($tableOrFields, '<x-action-button')) {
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
                    'extends' => null,
                    'has_parent_directive' => false,
                    'overridden_sections' => [],
                    'replaced_root_sections' => [],
                    'is_hook_partial' => true,
                    'is_referenced' => true,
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
                'extends' => null,
                'has_parent_directive' => false,
                'overridden_sections' => [],
                'replaced_root_sections' => [],
                'is_hook_partial' => true,
                'is_referenced' => false,
            ],
        ];
    }

    /** @return array<string, mixed> */
    protected function analyzeCustomPhpFile(string $pkgName, string $modelName, string $moduleDir, string $rel): array
    {
        if (str_starts_with($rel, 'Routes/') && str_ends_with($rel, 'Route.custom.php')) {
            return [
                'layer' => 'code',
                'origin' => 'custom_override',
                'execution_status' => 'executed_with_parent',
                'parent_behavior' => 'extension_only',
                'gapp_changes_executed' => true,
                'badge_label' => __('Override · Routes'),
                'summary_fr' => __('Routes custom chargées avant la route Gapp : étend les endpoints sans bloquer le CRUD généré.'),
                'details' => [
                    'base_class' => null,
                    'calls_parent' => false,
                    'added_methods' => [],
                    'extended_base_methods' => [],
                    'replaced_base_methods' => [],
                    'is_hook_only' => true,
                ],
            ];
        }

        if (str_starts_with($rel, "Services/Traits/{$modelName}/")) {
            $traitName = pathinfo($rel, PATHINFO_FILENAME);
            $servicePath = "{$moduleDir}/Services/{$modelName}Service.php";
            $usedInService = is_file($servicePath) && str_contains((string) file_get_contents($servicePath), $traitName);

            return [
                'layer' => 'code',
                'origin' => 'custom_override',
                'execution_status' => $usedInService ? 'executed_with_parent' : 'orphan_not_executed',
                'parent_behavior' => $usedInService ? 'extension_only' : 'not_referenced',
                'gapp_changes_executed' => $usedInService ? true : null,
                'badge_label' => $usedInService ? __('Override · Trait') : __('Trait inutilisé'),
                'summary_fr' => $usedInService
                    ? __('Trait métier utilisé par :modelService : enrichit le service sans casser Base:modelService.', ['model' => $modelName])
                    : __('Trait présent dans Services/Traits/:model mais non importé dans :modelService.', ['model' => $modelName]),
                'details' => [
                    'base_class' => null,
                    'calls_parent' => false,
                    'added_methods' => [],
                    'extended_base_methods' => [],
                    'replaced_base_methods' => [],
                    'is_hook_only' => true,
                ],
            ];
        }

        $childMethods = $this->extractMethodsWithParentInfo("{$moduleDir}/{$rel}");
        $baseRel = $this->resolveBaseClassPath($modelName, $rel);
        $baseMethods = ($baseRel && is_file("{$moduleDir}/{$baseRel}"))
            ? array_keys($this->extractMethodsWithParentInfo("{$moduleDir}/{$baseRel}"))
            : [];
        $baseMethodLower = array_flip(array_map('strtolower', $baseMethods));

        $extended = [];
        $replaced = [];
        $added = [];
        $anyCallsParent = false;

        foreach ($childMethods as $method => $callsParent) {
            if ($callsParent) {
                $anyCallsParent = true;
            }
            $lower = strtolower($method);
            $isBaseMethod = isset($baseMethodLower[$lower]) || in_array($lower, self::CORE_BASE_METHODS, true);

            if ($isBaseMethod && !$callsParent) {
                $replaced[] = $method;
            } elseif ($isBaseMethod && $callsParent) {
                $extended[] = $method;
            } else {
                $added[] = $method;
            }
        }

        $hasReplaced = count($replaced) > 0;
        $status = $hasReplaced ? 'partial_parent' : 'executed_with_parent';

        return [
            'layer' => 'code',
            'origin' => 'custom_override',
            'execution_status' => $status,
            'parent_behavior' => $hasReplaced ? 'replaces_methods' : ($anyCallsParent ? 'keeps_parent' : 'extension_only'),
            'gapp_changes_executed' => !$hasReplaced,
            'badge_label' => $hasReplaced ? __('Remplace Base*') : __('Override + Base*'),
            'summary_fr' => $hasReplaced
                ? __('Override développeur sain, mais ces méthodes redéfinissent Base* sans parent:: (:methods) — leurs futures mises à jour Gapp y seront ignorées.', ['methods' => implode(', ', $replaced)])
                : __('Override normal développeur : conserve l’exécution de Base* (:detail). Jamais écrasé par gapp make:crud.', [
                    'detail' => !empty($extended) ? ('parent:: sur ' . implode(', ', $extended)) : ('ajouts/hooks : ' . (implode(', ', $added) ?: 'propriétés')),
                ]),
            'details' => [
                'base_class' => $baseRel,
                'calls_parent' => $anyCallsParent,
                'added_methods' => $added,
                'extended_base_methods' => $extended,
                'replaced_base_methods' => $replaced,
                'is_hook_only' => !$hasReplaced && empty($extended),
            ],
        ];
    }

    protected function resolveBaseClassPath(string $modelName, string $rel): ?string
    {
        return match ($rel) {
            "Services/{$modelName}Service.php" => "Services/Base/Base{$modelName}Service.php",
            "Controllers/{$modelName}Controller.php" => "Controllers/Base/Base{$modelName}Controller.php",
            "App/Requests/{$modelName}Request.php" => "App/Requests/Base/Base{$modelName}Request.php",
            "Models/{$modelName}.php" => "Models/Base/Base{$modelName}.php",
            "App/Exports/{$modelName}Export.php" => "App/Exports/Base/Base{$modelName}Export.php",
            "App/Imports/{$modelName}Import.php" => "App/Imports/Base/Base{$modelName}Import.php",
            default => null,
        };
    }

    /** @return array<string, bool> methodName => callsParent */
    protected function extractMethodsWithParentInfo(string $fullPath): array
    {
        if (isset($this->classMethodsCache[$fullPath])) {
            return $this->classMethodsCache[$fullPath];
        }
        if (!is_file($fullPath)) {
            return $this->classMethodsCache[$fullPath] = [];
        }

        $tokens = token_get_all((string) file_get_contents($fullPath));
        $methods = [];
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) {
                continue;
            }

            // Chercher le nom de méthode après T_FUNCTION
            $name = null;
            $j = $i + 1;
            while ($j < $count) {
                $tk = $tokens[$j];
                if (is_array($tk) && $tk[0] === T_STRING) {
                    $name = $tk[1];
                    break;
                }
                if ($tk === '(' || $tk === '{' || $tk === ';') {
                    break;
                }
                $j++;
            }
            if (!$name) {
                continue;
            }

            // Avancer jusqu'à '{' du corps de la méthode (ignorer signatures abstraites)
            while ($j < $count && $tokens[$j] !== '{' && $tokens[$j] !== ';') {
                $j++;
            }
            if ($j >= $count || $tokens[$j] !== '{') {
                continue;
            }

            $depth = 0;
            $callsParent = false;
            for (; $j < $count; $j++) {
                $tk = $tokens[$j];
                if ($tk === '{') {
                    $depth++;
                } elseif ($tk === '}') {
                    $depth--;
                    if ($depth <= 0) {
                        break;
                    }
                } elseif (is_array($tk) && $tk[0] === T_STRING && strtolower($tk[1]) === 'parent') {
                    $next = $tokens[$j + 1] ?? null;
                    if (is_array($next) && $next[0] === T_DOUBLE_COLON) {
                        $callsParent = true;
                    }
                }
            }

            $methods[$name] = $callsParent;
            $i = $j;
        }

        return $this->classMethodsCache[$fullPath] = $methods;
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

    /**
     * @param array<string, int> $stats
     * @return array<string, mixed>
     */
    protected function buildExecutionSummary(array $stats, int $viewCount, int $codeCount, int $unlockedCount): array
    {
        if ($viewCount === 0 && $codeCount === 0 && $unlockedCount === 0) {
            return [
                'status' => 'full_gapp',
                'label' => __('100 % Natif Gapp'),
                'gapp_parent_executed' => true,
            ];
        }

        if ($unlockedCount > 0) {
            return [
                'status' => 'unlocked_warning',
                'label' => __('Verrou Base* ouvert (:count)', ['count' => $unlockedCount]),
                'gapp_parent_executed' => false,
            ];
        }

        if ($stats['view_replaces_parent'] > 0) {
            return [
                'status' => 'shadowed_by_custom',
                'label' => __('Vue parente remplacée (:count)', ['count' => $stats['view_replaces_parent']]),
                'gapp_parent_executed' => false,
            ];
        }

        if ($stats['view_partial_parent'] > 0 || $stats['code_replaces_methods'] > 0 || $stats['view_orphan'] > 0) {
            return [
                'status' => 'partial_gapp',
                'label' => __('Parent Gapp partiel'),
                'gapp_parent_executed' => true,
            ];
        }

        return [
            'status' => 'full_gapp',
            'label' => __('Parent Gapp exécuté'),
            'gapp_parent_executed' => true,
        ];
    }
}
