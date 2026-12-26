<?php
// Gapp v3



namespace Modules\PkgSessions\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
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
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Modules\PkgSessions\App\Exports\SessionFormationExport;
use Modules\PkgSessions\App\Imports\SessionFormationImport;
use Modules\PkgSessions\App\Requests\SessionFormationRequest;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité SessionFormation.
 *
 * @gapp-version V3
 */
class BaseSessionFormationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'sessionFormation';
    protected string $viewPrefix = 'PkgSessions::sessionFormation';
    protected string $routePrefix = 'sessionFormations';
    protected string $bulkIdsKey = 'sessionFormation_ids';
    protected string $formRequestClass = SessionFormationRequest::class;
    protected string $singularTranslationKey = 'PkgSessions::sessionFormation.singular';
    protected string $pluralTranslationKey = 'PkgSessions::sessionFormation.plural';

    protected array $filterableFields = ['filiere_id', 'annee_formation_id'];
    protected array $nullableFields = ['code', 'thematique', 'filiere_id', 'contraintes_prototype', 'contraintes_projet', 'remarques', 'date_debut', 'date_fin', 'jour_feries_vacances', 'annee_formation_id'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'titre' => '',
        'code' => '',
        'thematique' => '',
        'filiere_id' => '',
        'objectifs_pedagogique' => '',
        'titre_prototype' => '',
        'description_prototype' => '',
        'contraintes_prototype' => '',
        'titre_projet' => '',
        'description_projet' => '',
        'contraintes_projet' => '',
        'remarques' => '',
        'date_debut' => '',
        'date_fin' => '',
        'jour_feries_vacances' => '',
        'annee_formation_id' => '',
    ];

    protected ?string $exportClass = SessionFormationExport::class;
    protected ?string $importClass = SessionFormationImport::class;

    protected SessionFormationService $sessionFormationService;
    protected FiliereService $filiereService;
    protected AnneeFormationService $anneeFormationService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected NatureLivrableService $natureLivrableService;
    protected GroupeService $groupeService;
    protected FormateurService $formateurService;
    protected ProjetService $projetService;
    protected EvaluateurService $evaluateurService;
    protected AffectationProjetService $affectationProjetService;
    protected ApprenantService $apprenantService;
    protected LivrableService $livrableService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheService $tacheService;
    protected TacheAffectationService $tacheAffectationService;
    protected SysColorService $sysColorService;
    protected PhaseProjetService $phaseProjetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected MobilisationUaService $mobilisationUaService;

    /**
     * Initialise les services nécessaires à l'entité SessionFormation et à ses sélecteurs relationnels.
     */
    public function __construct(
        SessionFormationService $sessionFormationService,
        FiliereService $filiereService,
        AnneeFormationService $anneeFormationService,
        UniteApprentissageService $uniteApprentissageService,
        NatureLivrableService $natureLivrableService,
        GroupeService $groupeService,
        FormateurService $formateurService,
        ProjetService $projetService,
        EvaluateurService $evaluateurService,
        AffectationProjetService $affectationProjetService,
        ApprenantService $apprenantService,
        LivrableService $livrableService,
        RealisationProjetService $realisationProjetService,
        TacheService $tacheService,
        TacheAffectationService $tacheAffectationService,
        SysColorService $sysColorService,
        PhaseProjetService $phaseProjetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        MobilisationUaService $mobilisationUaService
    ) {
        parent::__construct();
        $this->service = $sessionFormationService;
        $this->sessionFormationService = $sessionFormationService;
        $this->filiereService = $filiereService;
        $this->anneeFormationService = $anneeFormationService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->natureLivrableService = $natureLivrableService;
        $this->groupeService = $groupeService;
        $this->formateurService = $formateurService;
        $this->projetService = $projetService;
        $this->evaluateurService = $evaluateurService;
        $this->affectationProjetService = $affectationProjetService;
        $this->apprenantService = $apprenantService;
        $this->livrableService = $livrableService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheService = $tacheService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->sysColorService = $sysColorService;
        $this->phaseProjetService = $phaseProjetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->mobilisationUaService = $mobilisationUaService;
    }

    /**
     * Crée un(e) sessionFormation validé(e) par `SessionFormationRequest` via `CrudController::handleStore()`.
     */
    public function store(SessionFormationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) sessionFormation validé(e) par `SessionFormationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(SessionFormationRequest $request, string $id)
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
            'uniteApprentissages' => $this->uniteApprentissageService->all(),
            'sessionFormations' => $this->sessionFormationService->all(),
            'alignementUaPermissions' => $this->buildEntityPermissions('alignementUa'),
            'natureLivrables' => $this->natureLivrableService->all(),
            'livrableSessionPermissions' => $this->buildEntityPermissions('livrableSession'),
            'groupes' => $this->groupeService->all(),
            'formateurs' => $this->formateurService->all(),
            'projetPermissions' => $this->buildEntityPermissions('projet'),
            'projets' => $this->projetService->all(),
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
            'tacheAffectationPermissions' => $this->buildEntityPermissions('tacheAffectation'),
            'sysColors' => $this->sysColorService->all(),
            'equipeProjetPermissions' => $this->buildEntityPermissions('equipeProjet'),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'phaseProjets' => $this->phaseProjetService->all(),
            'phaseEvaluations' => $this->phaseEvaluationService->all(),
            'chapitres' => $this->chapitreService->all(),
            'mobilisationUas' => $this->mobilisationUaService->all(),
            'projetOrigineNotes' => $this->projetService->all(),
            'tachePermissions' => $this->buildEntityPermissions('tache'),
            'livrablePermissions' => $this->buildEntityPermissions('livrable'),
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
        return $this->sessionFormationService->getRelationsSummary($item);
    }

    public function add_projet(Request $request, string $id)
    {
        $this->sessionFormationService->add_projet($id);
        if ($request->ajax()) {
            return JsonResponseHelper::success('Le projet a été ajouté avec succès');
        }
        return redirect()->route('sessionFormations.index')->with(
            'success',
            'Le projet a été ajouté avec succès'
        );
    }
}
