<?php
// Gapp v3



namespace Modules\PkgApprenants\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprenants\App\Exports\GroupeExport;
use Modules\PkgApprenants\App\Imports\GroupeImport;
use Modules\PkgApprenants\App\Requests\GroupeRequest;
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
 * Contrôleur de base généré par Gapp pour l'entité Groupe.
 *
 * @gapp-version V3
 */
class BaseGroupeController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'groupe';
    protected string $viewPrefix = 'PkgApprenants::groupe';
    protected string $routePrefix = 'groupes';
    protected string $bulkIdsKey = 'groupe_ids';
    protected string $formRequestClass = GroupeRequest::class;
    protected string $singularTranslationKey = 'PkgApprenants::groupe.singular';
    protected string $pluralTranslationKey = 'PkgApprenants::groupe.plural';

    protected array $filterableFields = ['filiere_id', 'annee_formation_id'];
    protected array $nullableFields = ['nom', 'description', 'filiere_id', 'annee_formation_id'];
    protected array $defaultFormValues = [
        'code' => '',
        'nom' => '',
        'description' => '',
        'filiere_id' => '',
        'annee_formation_id' => '',
        'apprenants' => [],
        'formateurs' => [],
    ];

    protected ?string $exportClass = GroupeExport::class;
    protected ?string $importClass = GroupeImport::class;

    protected GroupeService $groupeService;
    protected FiliereService $filiereService;
    protected AnneeFormationService $anneeFormationService;
    protected ApprenantService $apprenantService;
    protected FormateurService $formateurService;
    protected ProjetService $projetService;
    protected EvaluateurService $evaluateurService;
    protected AffectationProjetService $affectationProjetService;
    protected LivrableService $livrableService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheService $tacheService;
    protected TacheAffectationService $tacheAffectationService;
    protected RealisationTacheService $realisationTacheService;
    protected UserService $userService;
    protected SessionFormationService $sessionFormationService;
    protected SysColorService $sysColorService;
    protected PhaseProjetService $phaseProjetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected MobilisationUaService $mobilisationUaService;
    protected NatureLivrableService $natureLivrableService;
    protected UniteApprentissageService $uniteApprentissageService;

    /**
     * Initialise les services nécessaires à l'entité Groupe et à ses sélecteurs relationnels.
     */
    public function __construct(
        GroupeService $groupeService,
        FiliereService $filiereService,
        AnneeFormationService $anneeFormationService,
        ApprenantService $apprenantService,
        FormateurService $formateurService,
        ProjetService $projetService,
        EvaluateurService $evaluateurService,
        AffectationProjetService $affectationProjetService,
        LivrableService $livrableService,
        RealisationProjetService $realisationProjetService,
        TacheService $tacheService,
        TacheAffectationService $tacheAffectationService,
        RealisationTacheService $realisationTacheService,
        UserService $userService,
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
        $this->service = $groupeService;
        $this->groupeService = $groupeService;
        $this->filiereService = $filiereService;
        $this->anneeFormationService = $anneeFormationService;
        $this->apprenantService = $apprenantService;
        $this->formateurService = $formateurService;
        $this->projetService = $projetService;
        $this->evaluateurService = $evaluateurService;
        $this->affectationProjetService = $affectationProjetService;
        $this->livrableService = $livrableService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheService = $tacheService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->realisationTacheService = $realisationTacheService;
        $this->userService = $userService;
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
     * Crée un(e) groupe validé(e) par `GroupeRequest` via `CrudController::handleStore()`.
     */
    public function store(GroupeRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) groupe validé(e) par `GroupeRequest` via `CrudController::handleUpdate()`.
     */
    public function update(GroupeRequest $request, string $id)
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
            'filieres' => $this->filiereService->all(),
            'anneeFormations' => $this->anneeFormationService->all(),
            'apprenants' => $this->apprenantService->all(),
            'formateurs' => $this->formateurService->all(),
            'projets' => $this->projetService->all(),
            'groupes' => $this->groupeService->all(),
            'evaluateurs' => $this->evaluateurService->all(),
            'affectationProjetPermissions' => $this->buildEntityPermissions('affectationProjet'),
            'affectationProjets' => $this->affectationProjetService->all(),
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
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->groupeService->getRelationsSummary($item);
    }
}
