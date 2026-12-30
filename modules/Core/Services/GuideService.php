<?php

namespace Modules\Core\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Service de gestion des guides utilisateurs Markdown multi-étapes par rôle et par contexte.
 */
class GuideService
{
    /**
     * Catalogue déclaratif des `7` guides disponibles dans `resources/guides/<directory>/`.
     *
     * @var array<string, array{directory: string, file: string, title: string, roles: array<int, string>}>
     */
    public const AVAILABLE_GUIDES = [
        'formateur' => [
            'directory' => 'formateur',
            'file' => 'guide-formateur.md',
            'title' => 'Guide Formateur',
            'roles' => [Role::FORMATEUR_ROLE],
        ],
        'apprenant' => [
            'directory' => 'apprenant',
            'file' => 'guide-apprenant.md',
            'title' => 'Guide Apprenant',
            'roles' => [Role::APPRENANT_ROLE],
        ],
        'admin-formateur' => [
            'directory' => 'admin-formateur',
            'file' => 'guide-admin-formateur.md',
            'title' => 'Guide Admin-Formateur',
            'roles' => [Role::ADMIN_FORMATEUR_ROLE],
        ],
        'surveillant-general' => [
            'directory' => 'surveillant-general',
            'file' => 'guide-surveillant-general.md',
            'title' => 'Guide Surveillant Général',
            'roles' => [Role::SURVEILLANT_GENERAL_ROLE],
        ],
        'chercheur' => [
            'directory' => 'chercheur',
            'file' => 'guide-chercheur.md',
            'title' => 'Guide Chercheur',
            'roles' => [Role::CHERCHEUR_ROLE],
        ],
        'admin' => [
            'directory' => 'admin',
            'file' => 'guide-admin.md',
            'title' => 'Guide Pilotage & Responsable de formation',
            'roles' => [Role::RESPONSABLE_FORMATION_ROLE],
        ],
        'evaluateur' => [
            'directory' => 'evaluateur',
            'file' => 'guide-evaluateur.md',
            'title' => 'Guide Évaluateur',
            'roles' => [Role::EVALUATEUR_ROLE],
        ],
    ];

    /**
     * Ordre de priorité pour le guide par défaut sur le tableau de bord générique.
     *
     * @var array<int, string>
     */
    protected const GUIDE_PRIORITY = [
        'admin',
        'admin-formateur',
        'surveillant-general',
        'formateur',
        'chercheur',
        'evaluateur',
        'apprenant',
    ];

    /**
     * Priorité de recherche d'un guide propriétaire sur les écrans métier (mode Tous mes rôles / Admin).
     *
     * @var array<int, string>
     */
    protected const DOMAIN_OWNER_PRIORITY = [
        'surveillant-general',
        'formateur',
        'admin-formateur',
        'evaluateur',
        'chercheur',
        'apprenant',
        'admin',
    ];

    /**
     * Préfixes de routes exclusivement pilotés par le guide `admin`.
     *
     * @var array<int, string>
     */
    protected const ADMIN_OWNED_ROUTE_PREFIXES = [
        'users.',
        'roles.',
        'permissions.',
        'menuItems.',
        'sysModules.',
        'sysControllers.',
        'sysModels.',
        'sysColors.',
        'featureDomains.',
        'features.',
        'userModelFilters.',
        'widgets.',
        'bordereauxOfficiels.',
        'core.guides.',
        'filieres.',
        'modules.',
        'formateurs.',
        'groupes.',
        'anneeFormations.',
    ];

    /**
     * Correspondance rôle -> slug de guide par défaut.
     *
     * @var array<string, string>
     */
    protected const ROLE_TO_GUIDE = [
        Role::RESPONSABLE_FORMATION_ROLE => 'admin',
        'root' => 'admin',
        Role::ADMIN_FORMATEUR_ROLE => 'admin-formateur',
        Role::SURVEILLANT_GENERAL_ROLE => 'surveillant-general',
        Role::FORMATEUR_ROLE => 'formateur',
        Role::CHERCHEUR_ROLE => 'chercheur',
        Role::EVALUATEUR_ROLE => 'evaluateur',
        Role::APPRENANT_ROLE => 'apprenant',
    ];

    /**
     * Cartographie complète des routes (`MenuRegistry.php`) vers les ancres par guide.
     *
     * @var array<string, array<string, string>>
     */
    protected const ROUTE_ANCHOR_MAP = [
        'formateur' => [
            'projets.' => 'affectation-projet-groupe',
            'affectationProjets.' => 'affectation-projet-groupe',
            'realisationProjets.' => 'affectation-projet-groupe',
            'livrablesRealisation.' => 'affectation-projet-groupe',
            'emploiTemps.' => 'ouverture-seance-et-presences',
            'seanceFormations.' => 'ouverture-seance-et-presences',
            'presences.' => 'ouverture-seance-et-presences',
            'seancePlannings.' => 'ouverture-seance-et-presences',
            'realisationTaches.' => 'regle-non-valide-tutoriel',
            'revisionTaches.' => 'regle-non-valide-tutoriel',
            'liveCodings.' => 'validation-pairs-n1',
            'apprenants.' => 'preparation-seances-et-referentiel',
            'taches.' => 'preparation-seances-et-referentiel',
            'livrables.' => 'preparation-seances-et-referentiel',
            'realisationCompetences.' => 'evaluation-n2-n3-competences',
            'realisationMicroCompetences.' => 'evaluation-n2-n3-competences',
            'realisationModules.' => 'evaluation-n2-n3-competences',
            'realisationUaPrototypes.' => 'evaluation-n2-n3-competences',
            'realisationUaProjets.' => 'evaluation-n2-n3-competences',
            'widgetUtilisateurs.groupeDashboard.' => 'usage-ethique-engagement',
            'widgetUtilisateurs.' => 'suivi-accompagnement-vs-besoin-aide',
            'dashboard.' => 'suivi-accompagnement-vs-besoin-aide',
            'dashbaord' => 'suivi-accompagnement-vs-besoin-aide',
            'dashboard' => 'suivi-accompagnement-vs-besoin-aide',
            'home' => 'suivi-accompagnement-vs-besoin-aide',
            'admin.home' => 'suivi-accompagnement-vs-besoin-aide',
        ],
        'apprenant' => [
            'realisationTaches.' => 'demarrage-et-absence',
            'presences.' => 'demarrage-et-absence',
            'seanceFormations.' => 'demarrage-et-absence',
            'realisationProjets.' => 'prompts-ia-tutoriels',
            'livrablesRealisation.' => 'prompts-ia-tutoriels',
            'liveCodings.' => 'live-coding-n1',
            'realisationQcms.' => 'live-coding-n2-et-n3',
            'realisationCompetences.' => 'live-coding-n2-et-n3',
            'realisationModules.' => 'live-coding-n2-et-n3',
            'profiles.' => 'progression-et-profil',
            'widgetUtilisateurs.' => 'besoin-aide-libre',
            'dashboard.' => 'besoin-aide-libre',
            'dashbaord' => 'besoin-aide-libre',
            'dashboard' => 'besoin-aide-libre',
            'home' => 'besoin-aide-libre',
            'admin.home' => 'besoin-aide-libre',
        ],
        'admin-formateur' => [
            'sessionFormations.' => 'sessions-indicatives-n2',
            'alignementUas.' => 'sessions-indicatives-n2',
            'livrableSessions.' => 'sessions-indicatives-n2',
            'realisationCompetences.' => 'methode-anti-trous',
            'realisationModules.' => 'methode-anti-trous',
            'uniteApprentissages.' => 'methode-anti-trous',
            'notionBases.' => 'methode-anti-trous',
            'competences.' => 'methode-anti-trous',
            'apprenants.' => 'retours-terrain-ua',
            'realisationProjets.' => 'retours-terrain-ua',
            'livrablesRealisation.' => 'retours-terrain-ua',
            'projets.' => 'referentiel-et-import',
            'widgets.' => 'referentiel-et-import',
            'widgetUtilisateurs.' => 'referentiel-et-import',
            'dashboard.' => 'referentiel-et-import',
            'dashbaord' => 'referentiel-et-import',
            'dashboard' => 'referentiel-et-import',
            'home' => 'referentiel-et-import',
            'admin.home' => 'referentiel-et-import',
        ],
        'surveillant-general' => [
            'apprenants.' => 'import-konosys-groupes',
            'groupes.' => 'import-konosys-groupes',
            'seanceFormations.' => 'assiduite-et-seances',
            'presences.' => 'assiduite-et-seances',
            'emploiTemps.' => 'assiduite-et-seances',
            'seancePlannings.' => 'cloture-seances-oubliees',
            'bordereauxOfficiels.' => 'liaison-api-centre',
            'widgetUtilisateurs.' => 'assiduite-et-seances',
            'dashboard.' => 'assiduite-et-seances',
            'dashbaord' => 'assiduite-et-seances',
            'dashboard' => 'assiduite-et-seances',
            'home' => 'assiduite-et-seances',
            'admin.home' => 'assiduite-et-seances',
        ],
        'chercheur' => [
            'profiles.' => 'acces-analytique-chercheur',
            'widgetUtilisateurs.' => 'indicateurs-recherche-action',
            'dashboard.' => 'indicateurs-recherche-action',
            'dashbaord' => 'indicateurs-recherche-action',
            'dashboard' => 'indicateurs-recherche-action',
            'home' => 'indicateurs-recherche-action',
            'admin.home' => 'indicateurs-recherche-action',
        ],
        'admin' => [
            'users.' => 'gestion-acces-menus',
            'roles.' => 'gestion-acces-menus',
            'permissions.' => 'gestion-acces-menus',
            'menuItems.' => 'gestion-menus',
            'sysModules.' => 'gestion-acces-menus',
            'sysControllers.' => 'gestion-acces-menus',
            'sysModels.' => 'gestion-acces-menus',
            'sysColors.' => 'gestion-acces-menus',
            'featureDomains.' => 'gestion-acces-menus',
            'features.' => 'gestion-acces-menus',
            'userModelFilters.' => 'gestion-acces-menus',
            'profiles.' => 'gestion-acces-menus',
            'filieres.' => 'pilotage-macro-filiere-ua',
            'modules.' => 'pilotage-macro-filiere-ua',
            'formateurs.' => 'pilotage-macro-filiere-ua',
            'groupes.' => 'pilotage-macro-filiere-ua',
            'anneeFormations.' => 'pilotage-macro-filiere-ua',
            'core.guides.' => 'consultation-guides',
            'bordereauxOfficiels.' => 'pilotage-audit-pv',
            'widgets.' => 'pilotage-audit-pv',
            'widgetUtilisateurs.' => 'pilotage-audit-pv',
            'dashboard.' => 'pilotage-audit-pv',
            'dashbaord' => 'pilotage-audit-pv',
            'dashboard' => 'pilotage-audit-pv',
            'home' => 'pilotage-audit-pv',
            'admin.home' => 'pilotage-audit-pv',
        ],
        'evaluateur' => [
            'evaluationRealisationProjets.' => 'evaluation-consultation-projets',
            'realisationProjets.' => 'evaluation-consultation-projets',
            'livrablesRealisation.' => 'evaluation-consultation-projets',
            'evaluationRealisationTaches.' => 'evaluation-grilles-soutenance',
            'realisationTaches.' => 'evaluation-grilles-soutenance',
            'profiles.' => 'evaluation-consultation-projets',
            'widgetUtilisateurs.' => 'evaluation-consultation-projets',
            'dashboard.' => 'evaluation-consultation-projets',
            'dashbaord' => 'evaluation-consultation-projets',
            'dashboard' => 'evaluation-consultation-projets',
            'home' => 'evaluation-consultation-projets',
            'admin.home' => 'evaluation-consultation-projets',
        ],
    ];

    /**
     * Repli par préfixe de package (`admin/<Package>/...`) lorsqu'une route nommée n'est pas reconnue.
     *
     * @var array<string, array<string, string>>
     */
    protected const PACKAGE_ANCHOR_MAP = [
        'formateur' => [
            'PkgAbsences' => 'ouverture-seance-et-presences',
            'PkgCreationProjet' => 'affectation-projet-groupe',
            'PkgRealisationProjets' => 'affectation-projet-groupe',
            'PkgRealisationTache' => 'regle-non-valide-tutoriel',
            'PkgApprentissage' => 'evaluation-n2-n3-competences',
            'PkgCreationTache' => 'preparation-seances-et-referentiel',
            'PkgApprenants' => 'preparation-seances-et-referentiel',
            'PkgWidgets' => 'suivi-accompagnement-vs-besoin-aide',
        ],
        'apprenant' => [
            'PkgRealisationTache' => 'demarrage-et-absence',
            'PkgRealisationProjets' => 'prompts-ia-tutoriels',
            'PkgApprentissage' => 'live-coding-n2-et-n3',
            'PkgAutorisation' => 'progression-et-profil',
            'PkgAbsences' => 'demarrage-et-absence',
            'PkgWidgets' => 'besoin-aide-libre',
        ],
        'admin-formateur' => [
            'PkgSessions' => 'sessions-indicatives-n2',
            'PkgCompetences' => 'methode-anti-trous',
            'PkgCreationProjet' => 'referentiel-et-import',
            'PkgCreationTache' => 'referentiel-et-import',
            'PkgApprentissage' => 'methode-anti-trous',
            'PkgApprenants' => 'retours-terrain-ua',
            'PkgRealisationProjets' => 'retours-terrain-ua',
            'PkgWidgets' => 'referentiel-et-import',
        ],
        'surveillant-general' => [
            'PkgAbsences' => 'assiduite-et-seances',
            'PkgApprenants' => 'import-konosys-groupes',
            'PkgTableauBord' => 'liaison-api-centre',
            'PkgWidgets' => 'assiduite-et-seances',
        ],
        'chercheur' => [
            'PkgWidgets' => 'indicateurs-recherche-action',
            'PkgAutorisation' => 'acces-analytique-chercheur',
        ],
        'admin' => [
            'Core' => 'gestion-acces-menus',
            'PkgAutorisation' => 'gestion-acces-menus',
            'PkgFormation' => 'pilotage-macro-filiere-ua',
            'PkgApprenants' => 'pilotage-macro-filiere-ua',
            'PkgTableauBord' => 'pilotage-audit-pv',
            'PkgWidgets' => 'pilotage-audit-pv',
        ],
        'evaluateur' => [
            'PkgEvaluateurs' => 'evaluation-grilles-soutenance',
            'PkgRealisationProjets' => 'evaluation-consultation-projets',
            'PkgRealisationTache' => 'evaluation-grilles-soutenance',
            'PkgWidgets' => 'evaluation-consultation-projets',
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
     * @return array<string, array{slug: string, directory: string, file: string, title: string, roles: array<int, string>}>
     */
    public function getAccessibleGuides(User $user): array
    {
        $user->loadMissing('roles');
        $activeRole = $this->activeRoleService()->getActiveRole($user);

        if ($activeRole !== null) {
            $hasFullAccess = in_array($activeRole, [Role::RESPONSABLE_FORMATION_ROLE, 'root'], true);
            $effectiveRoles = [$activeRole];
        } else {
            $userRoles = $user->roles->pluck('name')->all();
            $hasFullAccess = in_array(Role::RESPONSABLE_FORMATION_ROLE, $userRoles, true)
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
     * Indique si un dossier d'étapes `*.md` (ou un fichier plat legacy) existe pour ce guide.
     */
    public function guideFileExists(string $slug): bool
    {
        if (!$this->hasGuide($slug)) {
            return false;
        }

        $dir = $this->resolveGuideDirectory($slug);
        if (File::isDirectory($dir) && count($this->findMarkdownFilesInDirectory($dir)) > 0) {
            return true;
        }

        return File::exists($this->resolveGuidePath($slug));
    }

    /**
     * Charge les étapes ordonnées (`01-...md`..`NN-...md`) d'un guide ou bascule sur le fichier plat legacy.
     *
     * @return array<int, array{
     *     order: int,
     *     slug: string,
     *     anchor: string,
     *     title: string,
     *     html: string,
     *     toc: array<int, array{id: string, title: string, level: int, stepOrder: int, stepSlug: string}>,
     *     anchors: array<int, string>
     * }>
     *
     * @throws NotFoundHttpException
     */
    public function loadGuideSteps(string $slug): array
    {
        if (!$this->hasGuide($slug)) {
            throw new NotFoundHttpException("Guide introuvable : {$slug}");
        }

        $dir = $this->resolveGuideDirectory($slug);
        $files = File::isDirectory($dir) ? $this->findMarkdownFilesInDirectory($dir) : [];

        if ($files !== []) {
            $steps = [];
            $order = 1;

            foreach ($files as $file) {
                $filenameBase = pathinfo($file->getFilename(), PATHINFO_FILENAME);
                $stepSlug = $this->normalizeStepSlug($filenameBase);
                $parsed = $this->parseMarkdownWithAnchors(File::get($file->getPathname()));
                $primaryAnchor = $parsed['anchors'][0] ?? $stepSlug;
                $stepTitle = $parsed['toc'][0]['title']
                    ?? $parsed['firstHeadingTitle']
                    ?? ucfirst(str_replace('-', ' ', $stepSlug));

                $stepToc = array_map(
                    static fn (array $item): array => array_merge($item, [
                        'stepOrder' => $order,
                        'stepSlug' => $stepSlug,
                    ]),
                    $parsed['toc']
                );

                $relativeImagePath = 'images/guides/' . self::AVAILABLE_GUIDES[$slug]['directory'] . '/' . $filenameBase . '.jpg';
                $imageUrl = File::exists(public_path($relativeImagePath))
                    ? asset($relativeImagePath)
                    : null;

                $steps[] = [
                    'order' => $order,
                    'slug' => $stepSlug,
                    'anchor' => $primaryAnchor,
                    'title' => $stepTitle,
                    'imageUrl' => $imageUrl,
                    'imageAlt' => $stepTitle,
                    'html' => $parsed['html'],
                    'toc' => $stepToc,
                    'anchors' => $parsed['anchors'],
                ];

                $order++;
            }

            return $steps;
        }

        $legacyPath = $this->resolveGuidePath($slug);
        if (!File::exists($legacyPath)) {
            throw new NotFoundHttpException("Fichier de guide absent : " . self::AVAILABLE_GUIDES[$slug]['file']);
        }

        $parsed = $this->parseMarkdownWithAnchors(File::get($legacyPath));
        $primaryAnchor = $parsed['anchors'][0] ?? $slug;
        $stepTitle = $parsed['firstHeadingTitle'] ?? self::AVAILABLE_GUIDES[$slug]['title'];

        $stepToc = array_map(
            static fn (array $item): array => array_merge($item, [
                'stepOrder' => 1,
                'stepSlug' => $slug,
            ]),
            $parsed['toc']
        );

        return [[
            'order' => 1,
            'slug' => $slug,
            'anchor' => $primaryAnchor,
            'title' => $stepTitle,
            'html' => $parsed['html'],
            'toc' => $stepToc,
            'anchors' => $parsed['anchors'],
        ]];
    }

    /**
     * Charge, vérifie l'accès et assemble le guide multi-étapes en HTML structuré avec sommaire et ancres.
     *
     * @return array{
     *     slug: string,
     *     title: string,
     *     html: string,
     *     steps: array<int, array<string, mixed>>,
     *     toc: array<int, array{id: string, title: string, level: int, stepOrder: int, stepSlug: string}>,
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

        $steps = $this->loadGuideSteps($slug);

        $htmlSections = [];
        $combinedToc = [];
        $combinedAnchors = [];
        $cleanSteps = [];

        foreach ($steps as $step) {
            $stepSlug = $step['slug'];
            $primaryAnchor = $step['anchor'];
            $order = $step['order'];

            $htmlSections[] = '<section class="solilms-guide-step" id="step-' . e($stepSlug) . '" data-step-slug="' . e($stepSlug) . '" data-step-anchor="' . e($primaryAnchor) . '" data-step-order="' . $order . '">' . "\n"
                . $step['html']
                . '</section>';

            foreach ($step['toc'] as $tocItem) {
                $combinedToc[] = $tocItem;
            }
            foreach ($step['anchors'] as $anchor) {
                $combinedAnchors[] = $anchor;
            }

            $cleanSteps[] = [
                'order' => $order,
                'slug' => $stepSlug,
                'anchor' => $primaryAnchor,
                'title' => $step['title'],
                'imageUrl' => $step['imageUrl'] ?? null,
                'imageAlt' => $step['imageAlt'] ?? $step['title'],
                'html' => $step['html'],
                'anchors' => $step['anchors'],
            ];
        }

        return [
            'slug' => $slug,
            'title' => self::AVAILABLE_GUIDES[$slug]['title'],
            'html' => implode("\n", $htmlSections),
            'steps' => $cleanSteps,
            'toc' => $combinedToc,
            'anchors' => array_values(array_unique($combinedAnchors)),
        ];
    }

    /**
     * Résout le guide, l'ancre, l'étape et le libellé de contexte selon rôle actif, route et état écran.
     *
     * @param array{viewType?: ?string, apprenant_id?: mixed, path?: ?string, anchor?: ?string} $context
     * @return array{guide: string|null, anchor: string|null, stepSlug: string|null, contextLabel: string|null}
     */
    public function resolveContextForRoute(User $user, ?string $routeName, array $context = []): array
    {
        $accessible = $this->getAccessibleGuides($user);
        if ($accessible === []) {
            return [
                'guide' => null,
                'anchor' => null,
                'stepSlug' => null,
                'contextLabel' => null,
            ];
        }

        $cleanRoute = is_string($routeName) && trim($routeName) !== '' ? trim($routeName) : null;
        $viewType = isset($context['viewType']) && is_string($context['viewType']) ? trim($context['viewType']) : null;
        $apprenantIdRaw = $context['apprenant_id'] ?? null;
        $hasApprenantPreview = (is_string($apprenantIdRaw) && trim($apprenantIdRaw) !== '')
            || (is_numeric($apprenantIdRaw) && (int) $apprenantIdRaw > 0);
        $path = isset($context['path']) && is_string($context['path']) ? trim($context['path'], '/') : null;
        $explicitAnchor = isset($context['anchor']) && is_string($context['anchor']) && trim($context['anchor']) !== ''
            ? ltrim(trim($context['anchor']), '#')
            : null;
        $packageSlug = $this->extractPackageSlugFromPath($path);

        $isDashboard = $this->isDashboardRoute($cleanRoute, $path);
        $activeRole = $this->activeRoleService()->getActiveRole($user);

        $resolved = null;

        // 1. Cas particulier Tableau de bord en Vue Tableau (`viewType=table`)
        if ($isDashboard && $viewType === 'table') {
            $guideSlug = $this->resolveDefaultGuideSlug($user, $accessible);
            $anchor = 'personnaliser-tableau-bord';
            $step = $this->resolveStepForAnchor($guideSlug, $anchor);

            $resolved = [
                'guide' => $guideSlug,
                'anchor' => $anchor,
                'stepSlug' => $step['slug'] ?? $anchor,
                'contextLabel' => 'Tableau de bord — Personnalisation (Vue Tableau)',
            ];
        } elseif ($isDashboard && $hasApprenantPreview) {
            // 2. Cas particulier Aperçu Tableau de bord Apprenant (`apprenant_id` renseigné)
            if (array_key_exists('apprenant', $accessible)) {
                $anchor = 'besoin-aide-libre';
                $step = $this->resolveStepForAnchor('apprenant', $anchor);

                $resolved = [
                    'guide' => 'apprenant',
                    'anchor' => $anchor,
                    'stepSlug' => $step['slug'] ?? $anchor,
                    'contextLabel' => 'Aperçu Tableau de bord Apprenant',
                ];
            } else {
                $guideSlug = $this->resolveDefaultGuideSlug($user, $accessible);
                $anchor = $this->resolveAnchorForGuideAndRoute($guideSlug, $cleanRoute, $packageSlug);
                $step = $this->resolveStepForAnchor($guideSlug, $anchor);

                $resolved = [
                    'guide' => $guideSlug,
                    'anchor' => $step['anchor'] ?? $anchor,
                    'stepSlug' => $step['slug'] ?? $anchor,
                    'contextLabel' => 'Aperçu Tableau de bord Apprenant',
                ];
            }
        } elseif ($activeRole !== null) {
            // 3. Rôle actif isolé (`T-005`) : on résout strictement dans ce guide
            $guideSlug = $this->resolveDefaultGuideSlug($user, $accessible);
            if ($guideSlug === null) {
                return ['guide' => null, 'anchor' => null, 'stepSlug' => null, 'contextLabel' => null];
            }

            $anchor = $this->resolveAnchorForGuideAndRoute($guideSlug, $cleanRoute, $packageSlug);
            $step = $this->resolveStepForAnchor($guideSlug, $anchor, true);

            $resolved = [
                'guide' => $guideSlug,
                'anchor' => $step['anchor'] ?? $anchor,
                'stepSlug' => $step['slug'] ?? $anchor,
                'contextLabel' => $this->resolveContextLabel($cleanRoute, $step['title'] ?? null, $guideSlug),
            ];
        } else {
            // 4. Mode "Tous mes rôles" / Admin : priorité au guide propriétaire sur les écrans métier
            $guideSlug = null;
            $anchor = null;

            if (!$isDashboard && ($cleanRoute !== null || $packageSlug !== null)) {
                if ($this->isAdminOwnedRoute($cleanRoute) && array_key_exists('admin', $accessible)) {
                    $guideSlug = 'admin';
                    $anchor = $this->resolveAnchorForGuideAndRoute('admin', $cleanRoute, $packageSlug);
                } else {
                    foreach (self::DOMAIN_OWNER_PRIORITY as $candidateSlug) {
                        if (!array_key_exists($candidateSlug, $accessible)) {
                            continue;
                        }
                        $candidateAnchor = $this->resolveAnchorForGuideAndRoute($candidateSlug, $cleanRoute, $packageSlug);
                        if ($candidateAnchor !== null) {
                            $guideSlug = $candidateSlug;
                            $anchor = $candidateAnchor;
                            break;
                        }
                    }
                }
            }

            if ($guideSlug === null) {
                $guideSlug = $this->resolveDefaultGuideSlug($user, $accessible);
                if ($guideSlug === null) {
                    return ['guide' => null, 'anchor' => null, 'stepSlug' => null, 'contextLabel' => null];
                }
                $anchor = $this->resolveAnchorForGuideAndRoute($guideSlug, $cleanRoute, $packageSlug);
            }

            $step = $this->resolveStepForAnchor($guideSlug, $anchor, true);

            $resolved = [
                'guide' => $guideSlug,
                'anchor' => $step['anchor'] ?? $anchor,
                'stepSlug' => $step['slug'] ?? $anchor,
                'contextLabel' => $this->resolveContextLabel($cleanRoute, $step['title'] ?? null, $guideSlug),
            ];
        }

        // 5. Si une ancre explicite (ex. lien Widget "Ancre guide") est demandée sans slug et n'est pas dans le guide résolu,
        // on cherche le premier guide accessible qui contient cette ancre.
        if ($explicitAnchor !== null && $resolved['guide'] !== null && !$this->guideContainsAnchor($resolved['guide'], $explicitAnchor)) {
            $matchedGuide = $this->findAccessibleGuideByAnchor($accessible, $explicitAnchor);
            if ($matchedGuide !== null) {
                $step = $this->resolveStepForAnchor($matchedGuide, $explicitAnchor, false);

                return [
                    'guide' => $matchedGuide,
                    'anchor' => $explicitAnchor,
                    'stepSlug' => $step['slug'] ?? $explicitAnchor,
                    'contextLabel' => $step['title'] ?? self::AVAILABLE_GUIDES[$matchedGuide]['title'],
                ];
            }
        }

        return $resolved;
    }

    /**
     * @param array<string, array<string, mixed>> $accessible
     */
    protected function findAccessibleGuideByAnchor(array $accessible, string $anchor): ?string
    {
        foreach (self::DOMAIN_OWNER_PRIORITY as $candidateSlug) {
            if (!array_key_exists($candidateSlug, $accessible)) {
                continue;
            }
            if ($this->guideContainsAnchor($candidateSlug, $anchor)) {
                return $candidateSlug;
            }
        }

        foreach (array_keys($accessible) as $candidateSlug) {
            if ($this->guideContainsAnchor($candidateSlug, $anchor)) {
                return $candidateSlug;
            }
        }

        return null;
    }

    protected function guideContainsAnchor(string $guideSlug, string $anchor): bool
    {
        if (!$this->guideFileExists($guideSlug)) {
            return false;
        }

        foreach ($this->loadGuideSteps($guideSlug) as $step) {
            if (($step['anchor'] ?? null) === $anchor
                || in_array($anchor, $step['anchors'] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    protected function resolveGuideDirectory(string $slug): string
    {
        return resource_path('guides/' . self::AVAILABLE_GUIDES[$slug]['directory']);
    }

    protected function resolveGuidePath(string $slug): string
    {
        return resource_path('guides/' . self::AVAILABLE_GUIDES[$slug]['file']);
    }

    /**
     * @return array<int, \SplFileInfo>
     */
    protected function findMarkdownFilesInDirectory(string $directory): array
    {
        $files = array_values(array_filter(
            File::files($directory),
            static fn (\SplFileInfo $file): bool => strtolower($file->getExtension()) === 'md'
        ));

        usort(
            $files,
            static fn (\SplFileInfo $a, \SplFileInfo $b): int => strnatcasecmp($a->getFilename(), $b->getFilename())
        );

        return $files;
    }

    protected function normalizeStepSlug(string $filenameBase): string
    {
        $stripped = preg_replace('/^\d+[-_]/', '', $filenameBase);

        return is_string($stripped) && $stripped !== '' ? $stripped : $filenameBase;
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

    protected function resolveAnchorForGuideAndRoute(string $guideSlug, ?string $routeName, ?string $packageSlug = null): ?string
    {
        if (is_string($routeName) && trim($routeName) !== '') {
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
        }

        if ($packageSlug !== null && isset(self::PACKAGE_ANCHOR_MAP[$guideSlug][$packageSlug])) {
            return self::PACKAGE_ANCHOR_MAP[$guideSlug][$packageSlug];
        }

        return null;
    }

    protected function isDashboardRoute(?string $routeName, ?string $path): bool
    {
        if ($routeName !== null) {
            if (str_starts_with($routeName, 'widgetUtilisateurs.')
                || str_starts_with($routeName, 'dashboard.')
                || in_array($routeName, ['dashboard', 'dashbaord', 'home', 'admin.home'], true)) {
                return true;
            }
        }

        if ($path !== null && preg_match('#^admin(?:/(?:PkgWidgets/widgetUtilisateurs|tableau-de-bord))?$#', $path)) {
            return true;
        }

        return false;
    }

    protected function isAdminOwnedRoute(?string $routeName): bool
    {
        if ($routeName === null) {
            return false;
        }

        foreach (self::ADMIN_OWNED_ROUTE_PREFIXES as $prefix) {
            if (str_starts_with($routeName, $prefix)) {
                return true;
            }
        }

        return false;
    }

    protected function extractPackageSlugFromPath(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (preg_match('#^admin/(Core|Pkg[A-Za-z0-9]+)(?:/|$)#', $path, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * @return array{slug: string|null, anchor: string|null, title: string|null}
     */
    protected function resolveStepForAnchor(?string $guideSlug, ?string $anchor, bool $fallbackToFirstStep = false): array
    {
        if ($guideSlug === null || !$this->guideFileExists($guideSlug)) {
            return [
                'slug' => $anchor,
                'anchor' => $anchor,
                'title' => null,
            ];
        }

        $steps = $this->loadGuideSteps($guideSlug);
        if ($steps === []) {
            return ['slug' => $anchor, 'anchor' => $anchor, 'title' => null];
        }

        if ($anchor !== null) {
            foreach ($steps as $step) {
                if ($step['anchor'] === $anchor || in_array($anchor, $step['anchors'], true)) {
                    return [
                        'slug' => $step['slug'],
                        'anchor' => $anchor,
                        'title' => $step['title'],
                    ];
                }
            }

            if (!$fallbackToFirstStep) {
                return [
                    'slug' => $anchor,
                    'anchor' => $anchor,
                    'title' => null,
                ];
            }
        }

        if ($fallbackToFirstStep && $anchor === null) {
            $first = $steps[0];

            return [
                'slug' => $first['slug'],
                'anchor' => $first['anchor'],
                'title' => $first['title'],
            ];
        }

        return [
            'slug' => $steps[0]['slug'],
            'anchor' => $anchor,
            'title' => $steps[0]['title'],
        ];
    }

    protected function resolveContextLabel(?string $routeName, ?string $stepTitle, string $guideSlug): ?string
    {
        if (is_string($stepTitle) && trim($stepTitle) !== '') {
            return $stepTitle;
        }

        if ($routeName !== null) {
            return self::AVAILABLE_GUIDES[$guideSlug]['title'] . ' — ' . $routeName;
        }

        return self::AVAILABLE_GUIDES[$guideSlug]['title'];
    }

    /**
     * Parse le Markdown en HTML sécurisé en extrayant les ancres `{#slug}` des titres `#..######`.
     *
     * @return array{
     *     html: string,
     *     toc: array<int, array{id: string, title: string, level: int}>,
     *     anchors: array<int, string>,
     *     firstHeadingTitle: string|null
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
        $firstHeadingTitle = $headings[0]['title'] ?? null;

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
            'firstHeadingTitle' => $firstHeadingTitle,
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
