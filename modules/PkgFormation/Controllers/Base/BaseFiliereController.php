<?php
// Gapp v3



namespace Modules\PkgFormation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Modules\PkgCreationProjet\Services\NatureLivrableService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Services\PhaseProjetService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgFormation\App\Exports\FiliereExport;
use Modules\PkgFormation\App\Imports\FiliereImport;
use Modules\PkgFormation\App\Requests\FiliereRequest;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Filiere.
 *
 * @gapp-version V3
 */
class BaseFiliereController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'filiere';
    protected string $viewPrefix = 'PkgFormation::filiere';
    protected string $routePrefix = 'filieres';
    protected string $bulkIdsKey = 'filiere_ids';
    protected string $formRequestClass = FiliereRequest::class;
    protected string $singularTranslationKey = 'PkgFormation::filiere.singular';
    protected string $pluralTranslationKey = 'PkgFormation::filiere.plural';

    protected array $nullableFields = ['nom', 'description'];
    protected array $defaultFormValues = [
        'code' => '',
        'nom' => '',
        'description' => '',
    ];

    protected ?string $exportClass = FiliereExport::class;
    protected ?string $importClass = FiliereImport::class;

    protected FiliereService $filiereService;
    protected AnneeFormationService $anneeFormationService;
    protected ApprenantService $apprenantService;
    protected FormateurService $formateurService;
    protected ProjetService $projetService;
    protected EvaluateurService $evaluateurService;
    protected SessionFormationService $sessionFormationService;
    protected GroupeService $groupeService;
    protected SysColorService $sysColorService;
    protected NatureLivrableService $natureLivrableService;
    protected TacheService $tacheService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected PhaseProjetService $phaseProjetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected MobilisationUaService $mobilisationUaService;
    protected LivrableService $livrableService;

    /**
     * Initialise les services nécessaires à l'entité Filiere et à ses sélecteurs relationnels.
     */
    public function __construct(
        FiliereService $filiereService,
        AnneeFormationService $anneeFormationService,
        ApprenantService $apprenantService,
        FormateurService $formateurService,
        ProjetService $projetService,
        EvaluateurService $evaluateurService,
        SessionFormationService $sessionFormationService,
        GroupeService $groupeService,
        SysColorService $sysColorService,
        NatureLivrableService $natureLivrableService,
        TacheService $tacheService,
        UniteApprentissageService $uniteApprentissageService,
        PhaseProjetService $phaseProjetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        MobilisationUaService $mobilisationUaService,
        LivrableService $livrableService
    ) {
        parent::__construct();
        $this->service = $filiereService;
        $this->filiereService = $filiereService;
        $this->anneeFormationService = $anneeFormationService;
        $this->apprenantService = $apprenantService;
        $this->formateurService = $formateurService;
        $this->projetService = $projetService;
        $this->evaluateurService = $evaluateurService;
        $this->sessionFormationService = $sessionFormationService;
        $this->groupeService = $groupeService;
        $this->sysColorService = $sysColorService;
        $this->natureLivrableService = $natureLivrableService;
        $this->tacheService = $tacheService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->phaseProjetService = $phaseProjetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->livrableService = $livrableService;
    }

    /**
     * Crée un(e) filiere validé(e) par `FiliereRequest` via `CrudController::handleStore()`.
     */
    public function store(FiliereRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) filiere validé(e) par `FiliereRequest` via `CrudController::handleUpdate()`.
     */
    public function update(FiliereRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Fournit les collections relationnelles nécessaires aux filtres Select2 et modales.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return [
            'anneeFormations' => $this->anneeFormationService->all(),
            'apprenants' => $this->apprenantService->all(),
            'formateurs' => $this->formateurService->all(),
            'groupePermissions' => $this->buildEntityPermissions('groupe'),
            'projets' => $this->projetService->all(),
            'evaluateurs' => $this->evaluateurService->all(),
            'affectationProjetPermissions' => $this->buildEntityPermissions('affectationProjet'),
            'filieres' => $this->filiereService->all(),
            'sessionFormations' => $this->sessionFormationService->all(),
            'projetPermissions' => $this->buildEntityPermissions('projet'),
            'modulePermissions' => $this->buildEntityPermissions('module'),
            'competencePermissions' => $this->buildEntityPermissions('competence'),
            'groupes' => $this->groupeService->all(),
            'sysColors' => $this->sysColorService->all(),
            'equipeProjetPermissions' => $this->buildEntityPermissions('equipeProjet'),
            'natureLivrables' => $this->natureLivrableService->all(),
            'taches' => $this->tacheService->all(),
            'livrablePermissions' => $this->buildEntityPermissions('livrable'),
            'uniteApprentissages' => $this->uniteApprentissageService->all(),
            'mobilisationUaPermissions' => $this->buildEntityPermissions('mobilisationUa'),
            'resourcePermissions' => $this->buildEntityPermissions('resource'),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'phaseProjets' => $this->phaseProjetService->all(),
            'phaseEvaluations' => $this->phaseEvaluationService->all(),
            'chapitres' => $this->chapitreService->all(),
            'mobilisationUas' => $this->mobilisationUaService->all(),
            'projetOrigineNotes' => $this->projetService->all(),
            'livrables' => $this->livrableService->all(),
            'tachePermissions' => $this->buildEntityPermissions('tache'),
            'sessionFormationPermissions' => $this->buildEntityPermissions('sessionFormation'),
            'alignementUaPermissions' => $this->buildEntityPermissions('alignementUa'),
            'livrableSessionPermissions' => $this->buildEntityPermissions('livrableSession'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->filiereService->getRelationsSummary($item);
    }
}
