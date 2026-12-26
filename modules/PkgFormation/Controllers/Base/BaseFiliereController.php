<?php
// Gapp v3



namespace Modules\PkgFormation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\CompetenceService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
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
use Modules\PkgFormation\Services\ModuleService;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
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
    protected GroupeService $groupeService;
    protected EvaluateurService $evaluateurService;
    protected AffectationProjetService $affectationProjetService;
    protected LivrableService $livrableService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheService $tacheService;
    protected TacheAffectationService $tacheAffectationService;
    protected SessionFormationService $sessionFormationService;
    protected SysColorService $sysColorService;
    protected PhaseProjetService $phaseProjetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected MobilisationUaService $mobilisationUaService;
    protected NatureLivrableService $natureLivrableService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected ModuleService $moduleService;
    protected CompetenceService $competenceService;
    protected MicroCompetenceService $microCompetenceService;

    /**
     * Initialise les services nécessaires à l'entité Filiere et à ses sélecteurs relationnels.
     */
    public function __construct(
        FiliereService $filiereService,
        AnneeFormationService $anneeFormationService,
        ApprenantService $apprenantService,
        FormateurService $formateurService,
        ProjetService $projetService,
        GroupeService $groupeService,
        EvaluateurService $evaluateurService,
        AffectationProjetService $affectationProjetService,
        LivrableService $livrableService,
        RealisationProjetService $realisationProjetService,
        TacheService $tacheService,
        TacheAffectationService $tacheAffectationService,
        SessionFormationService $sessionFormationService,
        SysColorService $sysColorService,
        PhaseProjetService $phaseProjetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        MobilisationUaService $mobilisationUaService,
        NatureLivrableService $natureLivrableService,
        UniteApprentissageService $uniteApprentissageService,
        ModuleService $moduleService,
        CompetenceService $competenceService,
        MicroCompetenceService $microCompetenceService
    ) {
        parent::__construct();
        $this->service = $filiereService;
        $this->filiereService = $filiereService;
        $this->anneeFormationService = $anneeFormationService;
        $this->apprenantService = $apprenantService;
        $this->formateurService = $formateurService;
        $this->projetService = $projetService;
        $this->groupeService = $groupeService;
        $this->evaluateurService = $evaluateurService;
        $this->affectationProjetService = $affectationProjetService;
        $this->livrableService = $livrableService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheService = $tacheService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->sessionFormationService = $sessionFormationService;
        $this->sysColorService = $sysColorService;
        $this->phaseProjetService = $phaseProjetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->natureLivrableService = $natureLivrableService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->moduleService = $moduleService;
        $this->competenceService = $competenceService;
        $this->microCompetenceService = $microCompetenceService;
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
            'filieres' => $this->filiereService->all(),
            'anneeFormations' => $this->anneeFormationService->all(),
            'apprenants' => $this->apprenantService->all(),
            'formateurs' => $this->formateurService->all(),
            'groupePermissions' => $this->buildEntityPermissions('groupe'),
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
            'modulePermissions' => $this->buildEntityPermissions('module'),
            'modules' => $this->moduleService->all(),
            'competencePermissions' => $this->buildEntityPermissions('competence'),
            'competences' => $this->competenceService->all(),
            'microCompetencePermissions' => $this->buildEntityPermissions('microCompetence'),
            'microCompetences' => $this->microCompetenceService->all(),
            'uniteApprentissagePermissions' => $this->buildEntityPermissions('uniteApprentissage'),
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
