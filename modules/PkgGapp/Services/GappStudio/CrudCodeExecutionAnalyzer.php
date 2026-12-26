<?php

namespace Modules\PkgGapp\Services\GappStudio;

/**
 * Analyse statique en lecture seule des fichiers PHP personnalisés (Services, Controllers, Requests, Traits, Routes).
 */
class CrudCodeExecutionAnalyzer
{
    private const CORE_BASE_METHODS = [
        'index', 'create', 'store', 'show', 'edit', 'update', 'destroy',
        'bulkdelete', 'bulkupdate', 'getdata', 'datacalcul', 'patchinline',
        'updateattributes', 'all', 'allforselect', 'allquery', 'paginatestateless',
        'find', 'serializeitem', 'filter', 'getindexstats', 'getrelationssummary',
        'rules', 'authorize', 'messages', 'headings', 'map', 'collection', 'model',
    ];

    /** @var array<string, array<string, bool>> */
    protected array $classMethodsCache = [];

    /** @return array<string, mixed> */
    public function analyze(string $modelName, string $moduleDir, string $rel): array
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
                'details' => $this->emptyDetails(true),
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
                'details' => $this->emptyDetails(true),
            ];
        }

        $childMethods = $this->extractMethodsWithParentInfo("{$moduleDir}/{$rel}");
        $baseRel = $this->resolveBaseClassPath($modelName, $rel);
        $baseMethods = ($baseRel && is_file("{$moduleDir}/{$baseRel}"))
            ? array_keys($this->extractMethodsWithParentInfo("{$moduleDir}/{$baseRel}"))
            : [];
        $baseMethodLower = array_flip(array_map('strtolower', $baseMethods));

        $extended = $replaced = $added = [];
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

        return [
            'layer' => 'code',
            'origin' => 'custom_override',
            'execution_status' => $hasReplaced ? 'partial_parent' : 'executed_with_parent',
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

    public function hasCustomPhpClassCode(string $content): bool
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

    public function hasNonEmptyPhpTokens(string $content): bool
    {
        foreach (token_get_all($content) as $token) {
            if (!in_array(is_array($token) ? $token[0] : null, [T_OPEN_TAG, T_CLOSE_TAG, T_COMMENT, T_DOC_COMMENT, T_WHITESPACE], true)) {
                return true;
            }
        }
        return false;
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

    /** @return array<string, bool> */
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

    /** @return array<string, mixed> */
    protected function emptyDetails(bool $isHookOnly): array
    {
        return [
            'base_class' => null,
            'calls_parent' => false,
            'added_methods' => [],
            'extended_base_methods' => [],
            'replaced_base_methods' => [],
            'is_hook_only' => $isHookOnly,
        ];
    }
}
