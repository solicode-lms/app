<?php
// Gapp v3



namespace Modules\PkgFormation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Services\UserService;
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
use Modules\PkgFormation\App\Exports\AnneeFormationExport;
use Modules\PkgFormation\App\Imports\AnneeFormationImport;
use Modules\PkgFormation\App\Requests\AnneeFormationRequest;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité AnneeFormation.
 *
 * @gapp-version V3
 */
class BaseAnneeFormationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'anneeFormation';
    protected string $viewPrefix = 'PkgFormation::anneeFormation';
    protected string $routePrefix = 'anneeFormations';
    protected string $bulkIdsKey = 'anneeFormation_ids';
    protected string $formRequestClass = AnneeFormationRequest::class;
    protected string $singularTranslationKey = 'PkgFormation::anneeFormation.singular';
    protected string $pluralTranslationKey = 'PkgFormation::anneeFormation.plural';

    protected array $defaultFormValues = [
        'titre' => '',
        'date_debut' => '',
        'date_fin' => '',
    ];

    protected ?string $exportClass = AnneeFormationExport::class;
    protected ?string $importClass = AnneeFormationImport::class;

    protected AnneeFormationService $anneeFormationService;
    protected ProjetService $projetService;
    protected GroupeService $groupeService;
    protected EvaluateurService $evaluateurService;
    protected AffectationProjetService $affectationProjetService;
    protected ApprenantService $apprenantService;
    protected LivrableService $livrableService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheService $tacheService;
    protected TacheAffectationService $tacheAffectationService;
    protected RealisationTacheService $realisationTacheService;
    protected UserService $userService;
    protected FiliereService $filiereService;
    protected FormateurService $formateurService;
    protected SessionFormationService $sessionFormationService;
    protected SysColorService $sysColorService;
    protected PhaseProjetService $phaseProjetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected MobilisationUaService $mobilisationUaService;
    protected NatureLivrableService $natureLivrableService;
    protected UniteApprentissageService $uniteApprentissageService;

    /**
     * Initialise les services nécessaires à l'entité AnneeFormation et à ses sélecteurs relationnels.
     */
    public function __construct(
        AnneeFormationService $anneeFormationService,
        ProjetService $projetService,
        GroupeService $groupeService,
        EvaluateurService $evaluateurService,
        AffectationProjetService $affectationProjetService,
        ApprenantService $apprenantService,
        LivrableService $livrableService,
        RealisationProjetService $realisationProjetService,
        TacheService $tacheService,
        TacheAffectationService $tacheAffectationService,
        RealisationTacheService $realisationTacheService,
        UserService $userService,
        FiliereService $filiereService,
        FormateurService $formateurService,
        SessionFormationService $sessionFormationService,
        SysColorService $sysColorService,
        PhaseProjetService $phaseProjetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        MobilisationUaService $mobilisationUaService,
        NatureLivrableService $natureLivrableService,
        UniteApprentissageService $uniteApprentissageService
    ) {
        parent::__construct();
        $this->service = $anneeFormationService;
        $this->anneeFormationService = $anneeFormationService;
        $this->projetService = $projetService;
        $this->groupeService = $groupeService;
        $this->evaluateurService = $evaluateurService;
        $this->affectationProjetService = $affectationProjetService;
        $this->apprenantService = $apprenantService;
        $this->livrableService = $livrableService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheService = $tacheService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->realisationTacheService = $realisationTacheService;
        $this->userService = $userService;
        $this->filiereService = $filiereService;
        $this->formateurService = $formateurService;
        $this->sessionFormationService = $sessionFormationService;
        $this->sysColorService = $sysColorService;
        $this->phaseProjetService = $phaseProjetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->natureLivrableService = $natureLivrableService;
        $this->uniteApprentissageService = $uniteApprentissageService;
    }

    /**
     * Crée un(e) anneeFormation validé(e) par `AnneeFormationRequest` via `CrudController::handleStore()`.
     */
    public function store(AnneeFormationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) anneeFormation validé(e) par `AnneeFormationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(AnneeFormationRequest $request, string $id)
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
            'projets' => $this->projetService->all(),
            'groupes' => $this->groupeService->all(),
            'anneeFormations' => $this->anneeFormationService->all(),
            'evaluateurs' => $this->evaluateurService->all(),
            'affectationProjetPermissions' => $this->buildEntityPermissions('affectationProjet'),
            'affectationProjets' => $this->affectationProjetService->all(),
            'apprenants' => $this->apprenantService->all(),
            'etatsRealisationProjets' => EtatsRealisationProjet::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjetPermissions' => $this->buildEntityPermissions('realisationProjet'),
            'livrables' => $this->livrableService->all(),
            'realisationProjets' => $this->realisationProjetService->all(),
            'livrablesRealisationPermissions' => $this->buildEntityPermissions('livrablesRealisation'),
            'taches' => $this->tacheService->all(),
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'tacheAffectations' => $this->tacheAffectationService->all(),
            'realisationTachePermissions' => $this->buildEntityPermissions('realisationTache'),
            'realisationTaches' => $this->realisationTacheService->all(),
            'users' => $this->userService->all(),
            'historiqueRealisationTachePermissions' => $this->buildEntityPermissions('historiqueRealisationTache'),
            'tacheAffectationPermissions' => $this->buildEntityPermissions('tacheAffectation'),
            'filieres' => $this->filiereService->all(),
            'formateurs' => $this->formateurService->all(),
            'groupePermissions' => $this->buildEntityPermissions('groupe'),
            'sessionFormations' => $this->sessionFormationService->all(),
            'projetPermissions' => $this->buildEntityPermissions('projet'),
            'sysColors' => $this->sysColorService->all(),
            'equipeProjetPermissions' => $this->buildEntityPermissions('equipeProjet'),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'phaseProjets' => $this->phaseProjetService->all(),
            'phaseEvaluations' => $this->phaseEvaluationService->all(),
            'chapitres' => $this->chapitreService->all(),
            'mobilisationUas' => $this->mobilisationUaService->all(),
            'projetOrigineNotes' => $this->projetService->all(),
            'tachePermissions' => $this->buildEntityPermissions('tache'),
            'natureLivrables' => $this->natureLivrableService->all(),
            'livrablePermissions' => $this->buildEntityPermissions('livrable'),
            'uniteApprentissages' => $this->uniteApprentissageService->all(),
            'mobilisationUaPermissions' => $this->buildEntityPermissions('mobilisationUa'),
            'resourcePermissions' => $this->buildEntityPermissions('resource'),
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
        return $this->anneeFormationService->getRelationsSummary($item);
    }
}
