<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgCreationProjet\App\Exports\ProjetExport;
use Modules\PkgCreationProjet\App\Imports\ProjetImport;
use Modules\PkgCreationProjet\App\Requests\ProjetRequest;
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
 * Contrôleur de base généré par Gapp pour l'entité Projet.
 *
 * @gapp-version V3
 */
class BaseProjetController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'projet';
    protected string $viewPrefix = 'PkgCreationProjet::projet';
    protected string $routePrefix = 'projets';
    protected string $bulkIdsKey = 'projet_ids';
    protected string $formRequestClass = ProjetRequest::class;
    protected string $singularTranslationKey = 'PkgCreationProjet::projet.singular';
    protected string $pluralTranslationKey = 'PkgCreationProjet::projet.plural';

    protected array $filterableFields = ['filiere_id', 'groupe_id', 'session_formation_id', 'formateur_id'];
    protected array $nullableFields = ['ordre', 'session_formation_id'];
    protected array $booleanFields = ['is_auto_insert_chapitres', 'is_auto_calcule_note_realisation', 'is_session_formation'];
    protected array $defaultFormValues = [
        'filiere_id' => '',
        'ordre' => '',
        'groupe_id' => '',
        'session_formation_id' => '',
        'titre' => '',
        'travail_a_faire' => '',
        'critere_de_travail' => '',
        'formateur_id' => '',
        'is_auto_insert_chapitres' => false,
        'is_auto_calcule_note_realisation' => false,
    ];

    protected ?string $exportClass = ProjetExport::class;
    protected ?string $importClass = ProjetImport::class;

    protected ProjetService $projetService;
    protected FiliereService $filiereService;
    protected GroupeService $groupeService;
    protected SessionFormationService $sessionFormationService;
    protected FormateurService $formateurService;
    protected AnneeFormationService $anneeFormationService;
    protected EvaluateurService $evaluateurService;
    protected AffectationProjetService $affectationProjetService;
    protected ApprenantService $apprenantService;
    protected LivrableService $livrableService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheService $tacheService;
    protected TacheAffectationService $tacheAffectationService;
    protected RealisationTacheService $realisationTacheService;
    protected UserService $userService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected PhaseProjetService $phaseProjetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected MobilisationUaService $mobilisationUaService;
    protected SysColorService $sysColorService;
    protected NatureLivrableService $natureLivrableService;

    /**
     * Initialise les services nécessaires à l'entité Projet et à ses sélecteurs relationnels.
     */
    public function __construct(
        ProjetService $projetService,
        FiliereService $filiereService,
        GroupeService $groupeService,
        SessionFormationService $sessionFormationService,
        FormateurService $formateurService,
        AnneeFormationService $anneeFormationService,
        EvaluateurService $evaluateurService,
        AffectationProjetService $affectationProjetService,
        ApprenantService $apprenantService,
        LivrableService $livrableService,
        RealisationProjetService $realisationProjetService,
        TacheService $tacheService,
        TacheAffectationService $tacheAffectationService,
        RealisationTacheService $realisationTacheService,
        UserService $userService,
        UniteApprentissageService $uniteApprentissageService,
        PhaseProjetService $phaseProjetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        MobilisationUaService $mobilisationUaService,
        SysColorService $sysColorService,
        NatureLivrableService $natureLivrableService
    ) {
        parent::__construct();
        $this->service = $projetService;
        $this->projetService = $projetService;
        $this->filiereService = $filiereService;
        $this->groupeService = $groupeService;
        $this->sessionFormationService = $sessionFormationService;
        $this->formateurService = $formateurService;
        $this->anneeFormationService = $anneeFormationService;
        $this->evaluateurService = $evaluateurService;
        $this->affectationProjetService = $affectationProjetService;
        $this->apprenantService = $apprenantService;
        $this->livrableService = $livrableService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheService = $tacheService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->realisationTacheService = $realisationTacheService;
        $this->userService = $userService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->phaseProjetService = $phaseProjetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->sysColorService = $sysColorService;
        $this->natureLivrableService = $natureLivrableService;
    }

    /**
     * Crée un(e) projet validé(e) par `ProjetRequest` via `CrudController::handleStore()`.
     */
    public function store(ProjetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) projet validé(e) par `ProjetRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ProjetRequest $request, string $id)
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
            'groupes' => $this->groupeService->all(),
            'sessionFormations' => $this->sessionFormationService->all(),
            'formateurs' => $this->formateurService->all(),
            'projets' => $this->projetService->all(),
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
            'uniteApprentissages' => $this->uniteApprentissageService->all(),
            'mobilisationUaPermissions' => $this->buildEntityPermissions('mobilisationUa'),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'phaseProjets' => $this->phaseProjetService->all(),
            'phaseEvaluations' => $this->phaseEvaluationService->all(),
            'chapitres' => $this->chapitreService->all(),
            'mobilisationUas' => $this->mobilisationUaService->all(),
            'projetOrigineNotes' => $this->projetService->all(),
            'tachePermissions' => $this->buildEntityPermissions('tache'),
            'sysColors' => $this->sysColorService->all(),
            'equipeProjetPermissions' => $this->buildEntityPermissions('equipeProjet'),
            'natureLivrables' => $this->natureLivrableService->all(),
            'livrablePermissions' => $this->buildEntityPermissions('livrable'),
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
        return $this->projetService->getRelationsSummary($item);
    }

    public function clonerProjet(Request $request, string $id)
    {
        $this->projetService->clonerProjet($id);
        if ($request->ajax()) {
            return JsonResponseHelper::success('Le projet a été cloné avec succès.');
        }
        return redirect()->route('projets.index')->with(
            'success',
            'Le projet a été cloné avec succès.'
        );
    }
}
