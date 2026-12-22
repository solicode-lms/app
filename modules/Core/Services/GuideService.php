<?php

namespace Modules\Core\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Service de gestion des guides utilisateurs Markdown par rôle et par contexte.
 */
class GuideService
{
    /**
     * Catalogue déclaratif des guides disponibles dans `resources/guides/`.
     *
     * @var array<string, array{file: string, title: string, roles: array<int, string>}>
     */
    public const AVAILABLE_GUIDES = [
        'formateur' => [
            'file' => 'guide-formateur.md',
            'title' => 'Guide Formateur',
            'roles' => [Role::FORMATEUR_ROLE],
        ],
        'apprenant' => [
            'file' => 'guide-apprenant.md',
            'title' => 'Guide Apprenant',
            'roles' => [Role::APPRENANT_ROLE],
        ],
        'admin-formateur' => [
            'file' => 'guide-admin-formateur.md',
            'title' => 'Guide Admin-Formateur',
            'roles' => [Role::ADMIN_FORMATEUR_ROLE],
        ],
        'surveillant-general' => [
            'file' => 'guide-surveillant-general.md',
            'title' => 'Guide Surveillant Général',
            'roles' => [Role::SURVEILLANT_GENERAL_ROLE],
        ],
        'chercheur' => [
            'file' => 'guide-chercheur.md',
            'title' => 'Guide Chercheur',
            'roles' => [Role::CHERCHEUR_ROLE],
        ],
        'admin' => [
            'file' => 'guide-admin.md',
            'title' => 'Guide Pilotage & Administration',
            'roles' => [Role::ADMIN_ROLE],
        ],
    ];

    /**
     * Ordre de priorité pour choisir un guide par défaut lorsqu'un utilisateur détient plusieurs rôles.
     *
     * @var array<int, string>
     */
    protected const GUIDE_PRIORITY = [
        'admin',
        'admin-formateur',
        'surveillant-general',
        'formateur',
        'chercheur',
        'apprenant',
    ];

    /**
     * Correspondance rôle -> slug de guide par défaut.
     *
     * @var array<string, string>
     */
    protected const ROLE_TO_GUIDE = [
        Role::ADMIN_ROLE => 'admin',
        'root' => 'admin',
        Role::ADMIN_FORMATEUR_ROLE => 'admin-formateur',
        Role::SURVEILLANT_GENERAL_ROLE => 'surveillant-general',
        Role::FORMATEUR_ROLE => 'formateur',
        Role::CHERCHEUR_ROLE => 'chercheur',
        Role::APPRENANT_ROLE => 'apprenant',
    ];

    /**
     * Cartographie des préfixes de routes vers une ancre de guide par slug.
     *
     * @var array<string, array<string, string>>
     */
    protected const ROUTE_ANCHOR_MAP = [
        'formateur' => [
            'projets.' => 'affectation-projet-groupe',
            'affectationProjets.' => 'affectation-projet-groupe',
            'realisationProjets.' => 'affectation-projet-groupe',
            'realisationTaches.' => 'regle-non-valide-tutoriel',
            'revisionTaches.' => 'regle-non-valide-tutoriel',
            'liveCodings.' => 'validation-pairs-n1',
            'widgetUtilisateurs.' => 'suivi-accompagnement-vs-besoin-aide',
            'seanceFormations.' => 'suivi-accompagnement-vs-besoin-aide',
            'presences.' => 'suivi-accompagnement-vs-besoin-aide',
            'dashbaord' => 'suivi-accompagnement-vs-besoin-aide',
            'dashboard' => 'suivi-accompagnement-vs-besoin-aide',
            'home' => 'suivi-accompagnement-vs-besoin-aide',
        ],
        'apprenant' => [
            'realisationTaches.' => 'demarrage-et-absence',
            'realisationProjets.' => 'prompts-ia-tutoriels',
            'liveCodings.' => 'live-coding-n1',
            'realisationCompetences.' => 'live-coding-n2-et-n3',
            'realisationModules.' => 'live-coding-n2-et-n3',
            'widgetUtilisateurs.' => 'besoin-aide-libre',
            'dashbaord' => 'besoin-aide-libre',
            'dashboard' => 'besoin-aide-libre',
            'home' => 'besoin-aide-libre',
        ],
        'admin-formateur' => [
            'sessionFormations.' => 'sessions-indicatives-n2',
            'alignementUas.' => 'sessions-indicatives-n2',
            'livrableSessions.' => 'sessions-indicatives-n2',
            'projets.' => 'referentiel-et-import',
            'apprenants.' => 'referentiel-et-import',
            'widgets.' => 'referentiel-et-import',
            'widgetUtilisateurs.' => 'referentiel-et-import',
            'dashbaord' => 'referentiel-et-import',
            'dashboard' => 'referentiel-et-import',
            'home' => 'referentiel-et-import',
        ],
        'surveillant-general' => [
            'seanceFormations.' => 'assiduite-et-seances',
            'presences.' => 'assiduite-et-seances',
            'emploiTemps.' => 'assiduite-et-seances',
            'apprenants.' => 'import-konosys-groupes',
            'groupes.' => 'import-konosys-groupes',
            'bordereauxOfficiels.' => 'assiduite-et-seances',
            'widgetUtilisateurs.' => 'assiduite-et-seances',
            'dashbaord' => 'assiduite-et-seances',
            'dashboard' => 'assiduite-et-seances',
            'home' => 'assiduite-et-seances',
        ],
        'chercheur' => [
            'widgetUtilisateurs.' => 'indicateurs-recherche-action',
            'dashbaord' => 'indicateurs-recherche-action',
            'dashboard' => 'indicateurs-recherche-action',
            'home' => 'indicateurs-recherche-action',
        ],
        'admin' => [
            'menuItems.' => 'gestion-acces-menus',
            'users.' => 'gestion-acces-menus',
            'roles.' => 'gestion-acces-menus',
            'permissions.' => 'gestion-acces-menus',
            'core.guides.' => 'consultation-guides',
            'bordereauxOfficiels.' => 'pilotage-audit-pv',
            'widgetUtilisateurs.' => 'pilotage-audit-pv',
            'dashbaord' => 'pilotage-audit-pv',
            'dashboard' => 'pilotage-audit-pv',
            'home' => 'pilotage-audit-pv',
        ],
    ];

    protected ?ActiveRoleService $activeRoleService;

    public function __construct(?ActiveRoleService $activeRoleService = null)
    {
        $this->activeRoleService = $activeRoleService;
    }

    protected function activeRoleService(): ActiveRoleService
    {
        return $this->activeRoleService ??= app(ActiveRoleService::class);
    }

    /**
     * Vérifie si un slug appartient au catalogue `AVAILABLE_GUIDES`.
     */
    public function hasGuide(string $slug): bool
    {
        return array_key_exists($slug, self::AVAILABLE_GUIDES);
    }

    /**
     * Retourne les guides accessibles à l'utilisateur selon son rôle actif UI ou ses rôles détenus.
     *
     * @return array<string, array{slug: string, file: string, title: string, roles: array<int, string>}>
     */
    public function getAccessibleGuides(User $user): array
    {
        $user->loadMissing('roles');
        $activeRole = $this->activeRoleService()->getActiveRole($user);

        if ($activeRole !== null) {
            $hasFullAccess = in_array($activeRole, [Role::ADMIN_ROLE, 'root'], true);
            $effectiveRoles = [$activeRole];
        } else {
            $userRoles = $user->roles->pluck('name')->all();
            $hasFullAccess = in_array(Role::ADMIN_ROLE, $userRoles, true)
                || in_array('root', $userRoles, true);
            $effectiveRoles = $userRoles;
        }

        $accessible = [];
        foreach (self::AVAILABLE_GUIDES as $slug => $meta) {
            if ($hasFullAccess || count(array_intersect($effectiveRoles, $meta['roles'])) > 0) {
                $accessible[$slug] = array_merge(['slug' => $slug], $meta);
            }
        }

        return $accessible;
    }

    /**
     * Indique si l'utilisateur peut consulter le guide donné.
     */
    public function canAccessGuide(User $user, string $slug): bool
    {
        if (!$this->hasGuide($slug)) {
            return false;
        }

        return array_key_exists($slug, $this->getAccessibleGuides($user));
    }

    /**
     * Résout le guide et l'ancre contextuelle selon le rôle actif/par défaut et la route courante.
     *
     * @return array{guide: string|null, anchor: string|null}
     */
    public function resolveContextForRoute(User $user, ?string $routeName): array
    {
        $accessible = $this->getAccessibleGuides($user);
        if ($accessible === []) {
            return ['guide' => null, 'anchor' => null];
        }

        $guideSlug = $this->resolveDefaultGuideSlug($user, $accessible);
        if ($guideSlug === null) {
            return ['guide' => null, 'anchor' => null];
        }

        $anchor = $this->resolveAnchorForGuideAndRoute($guideSlug, $routeName);

        return [
            'guide' => $guideSlug,
            'anchor' => $anchor,
        ];
    }

    /**
     * Indique si le fichier Markdown d'un guide existe sur le disque.
     */
    public function guideFileExists(string $slug): bool
    {
        if (!$this->hasGuide($slug)) {
            return false;
        }

        return File::exists($this->resolveGuidePath($slug));
    }

    /**
     * Charge, vérifie l'accès et convertit le guide Markdown en HTML structuré avec sommaire et ancres.
     *
     * @return array{
     *     slug: string,
     *     title: string,
     *     html: string,
     *     toc: array<int, array{id: string, title: string, level: int}>,
     *     anchors: array<int, string>
     * }
     *
     * @throws AuthorizationException
     * @throws NotFoundHttpException
     */
    public function renderGuide(User $user, string $slug): array
    {
        if (!$this->hasGuide($slug)) {
            throw new NotFoundHttpException("Guide introuvable : {$slug}");
        }

        if (!$this->canAccessGuide($user, $slug)) {
            throw new AuthorizationException("Accès refusé au guide : {$slug}");
        }

        $path = $this->resolveGuidePath($slug);
        if (!File::exists($path)) {
            throw new NotFoundHttpException("Fichier de guide absent : " . self::AVAILABLE_GUIDES[$slug]['file']);
        }

        $markdown = File::get($path);
        $parsed = $this->parseMarkdownWithAnchors($markdown);

        return [
            'slug' => $slug,
            'title' => self::AVAILABLE_GUIDES[$slug]['title'],
            'html' => $parsed['html'],
            'toc' => $parsed['toc'],
            'anchors' => $parsed['anchors'],
        ];
    }

    protected function resolveGuidePath(string $slug): string
    {
        return resource_path('guides/' . self::AVAILABLE_GUIDES[$slug]['file']);
    }

    /**
     * @param array<string, array<string, mixed>> $accessible
     */
    protected function resolveDefaultGuideSlug(User $user, array $accessible): ?string
    {
        $activeRole = $this->activeRoleService()->getActiveRole($user);
        if ($activeRole !== null && isset(self::ROLE_TO_GUIDE[$activeRole])) {
            $mapped = self::ROLE_TO_GUIDE[$activeRole];
            if (array_key_exists($mapped, $accessible)) {
                return $mapped;
            }
        }

        foreach (self::GUIDE_PRIORITY as $candidateSlug) {
            if (array_key_exists($candidateSlug, $accessible)) {
                return $candidateSlug;
            }
        }

        $firstKey = array_key_first($accessible);

        return is_string($firstKey) ? $firstKey : null;
    }

    protected function resolveAnchorForGuideAndRoute(string $guideSlug, ?string $routeName): ?string
    {
        if (!is_string($routeName) || trim($routeName) === '') {
            return null;
        }

        $routeMap = self::ROUTE_ANCHOR_MAP[$guideSlug] ?? [];
        foreach ($routeMap as $pattern => $anchor) {
            if (str_ends_with($pattern, '.')) {
                if (str_starts_with($routeName, $pattern)) {
                    return $anchor;
                }
            } elseif ($routeName === $pattern || str_starts_with($routeName, $pattern . '.')) {
                return $anchor;
            }
        }

        return null;
    }

    /**
     * Parse le Markdown en HTML sécurisé en extrayant les ancres `{#slug}` des titres `#..######`.
     *
     * @return array{
     *     html: string,
     *     toc: array<int, array{id: string, title: string, level: int}>,
     *     anchors: array<int, string>
     * }
     */
    protected function parseMarkdownWithAnchors(string $markdown): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $markdown);
        $lines = explode("\n", $normalized);

        $cleanedLines = [];
        $headings = [];
        $inFencedCode = false;
        $fenceChar = '';

        foreach ($lines as $line) {
            if (preg_match('/^\s*(```+|~~~+)/', $line, $fenceMatch)) {
                $markerChar = $fenceMatch[1][0];
                if (!$inFencedCode) {
                    $inFencedCode = true;
                    $fenceChar = $markerChar;
                } elseif ($markerChar === $fenceChar) {
                    $inFencedCode = false;
                    $fenceChar = '';
                }
                $cleanedLines[] = $line;
                continue;
            }

            if (!$inFencedCode && preg_match('/^(#{1,6})\s+(.+?)(?:\s+\{#([a-z0-9\-]+)\})?\s*$/u', $line, $headingMatch)) {
                $level = strlen($headingMatch[1]);
                $rawText = trim($headingMatch[2]);
                $anchorId = $headingMatch[3] ?? null;

                $cleanedLines[] = $headingMatch[1] . ' ' . $rawText;
                $headings[] = [
                    'level' => $level,
                    'id' => $anchorId !== '' ? $anchorId : null,
                    'title' => $this->toPlainHeadingText($rawText),
                ];
                continue;
            }

            $cleanedLines[] = $line;
        }

        $cleanedMarkdown = implode("\n", $cleanedLines);
        $html = Str::markdown($cleanedMarkdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $toc = [];
        $anchors = [];
        $cursor = 0;
        $headingCount = count($headings);

        $htmlWithIds = preg_replace_callback(
            '/<h([1-6])(\s[^>]*)?>(.*?)<\/h\1>/s',
            function (array $matches) use (&$cursor, $headings, $headingCount, &$toc, &$anchors): string {
                $level = (int) $matches[1];
                $attrs = $matches[2] ?? '';
                $innerHtml = $matches[3];

                $matchedHeading = null;
                while ($cursor < $headingCount) {
                    $candidate = $headings[$cursor];
                    $cursor++;
                    if ($candidate['level'] === $level) {
                        $matchedHeading = $candidate;
                        break;
                    }
                }

                if ($matchedHeading === null || $matchedHeading['id'] === null) {
                    return $matches[0];
                }

                $id = $matchedHeading['id'];
                $plainTitle = trim(html_entity_decode(strip_tags($innerHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($plainTitle === '') {
                    $plainTitle = $matchedHeading['title'];
                }

                $toc[] = [
                    'id' => $id,
                    'title' => $plainTitle,
                    'level' => $level,
                ];
                $anchors[] = $id;

                if (preg_match('/\sid=["\']/', $attrs)) {
                    $attrs = (string) preg_replace('/\sid=["\'][^"\']*["\']/', ' id="' . e($id) . '"', $attrs, 1);
                } else {
                    $attrs = ' id="' . e($id) . '"' . $attrs;
                }

                return "<h{$level}{$attrs}>{$innerHtml}</h{$level}>";
            },
            $html
        );

        return [
            'html' => is_string($htmlWithIds) ? $htmlWithIds : $html,
            'toc' => $toc,
            'anchors' => array_values(array_unique($anchors)),
        ];
    }

    protected function toPlainHeadingText(string $rawMarkdownHeading): string
    {
        $text = preg_replace('/!\[([^\]]*)\]\([^)]+\)/', '$1', $rawMarkdownHeading) ?? $rawMarkdownHeading;
        $text = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $text) ?? $text;
        $text = str_replace(['`', '**', '__', '~~'], '', $text);

        return trim($text);
    }
}
