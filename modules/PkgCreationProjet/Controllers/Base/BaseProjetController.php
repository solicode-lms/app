<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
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
use Modules\PkgQcm\Services\QcmService;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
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
    protected QcmService $qcmService;
    protected ApprenantService $apprenantService;
    protected TacheService $tacheService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected PhaseProjetService $phaseProjetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected LivrableService $livrableService;
    protected SysColorService $sysColorService;
    protected MobilisationUaService $mobilisationUaService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheAffectationService $tacheAffectationService;
    protected AffectationProjetService $affectationProjetService;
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
        QcmService $qcmService,
        ApprenantService $apprenantService,
        TacheService $tacheService,
        UniteApprentissageService $uniteApprentissageService,
        PhaseProjetService $phaseProjetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        LivrableService $livrableService,
        SysColorService $sysColorService,
        MobilisationUaService $mobilisationUaService,
        RealisationProjetService $realisationProjetService,
        TacheAffectationService $tacheAffectationService,
        AffectationProjetService $affectationProjetService,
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
        $this->qcmService = $qcmService;
        $this->apprenantService = $apprenantService;
        $this->tacheService = $tacheService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->phaseProjetService = $phaseProjetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->livrableService = $livrableService;
        $this->sysColorService = $sysColorService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->affectationProjetService = $affectationProjetService;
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
            'filieres' => $this->filiereService->allForSelect(),
            'groupes' => $this->groupeService->allForSelect(),
            'sessionFormations' => $this->sessionFormationService->allForSelect(),
            'formateurs' => $this->formateurService->allForSelect(),
            'anneeFormations' => $this->anneeFormationService->allForSelect(),
            'evaluateurs' => $this->evaluateurService->allForSelect(),
            'affectationProjetPermissions' => $this->buildEntityPermissions('affectationProjet'),
            'qcms' => $this->qcmService->allForSelect(),
            'affectationQcmProjetPermissions' => $this->buildEntityPermissions('affectationQcmProjet'),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatsRealisationProjets' => EtatsRealisationProjet::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjetPermissions' => $this->buildEntityPermissions('realisationProjet'),
            'taches' => $this->tacheService->allForSelect(),
            'tacheAffectationPermissions' => $this->buildEntityPermissions('tacheAffectation'),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'mobilisationUaPermissions' => $this->buildEntityPermissions('mobilisationUa'),
            'projets' => $this->projetService->allForSelect(),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'phaseProjets' => $this->phaseProjetService->allForSelect(),
            'phaseEvaluations' => $this->phaseEvaluationService->allForSelect(),
            'chapitres' => $this->chapitreService->allForSelect(),
            'projetOrigineNotes' => $this->projetService->allForSelect(),
            'livrables' => $this->livrableService->allForSelect(),
            'tachePermissions' => $this->buildEntityPermissions('tache'),
            'sysColors' => $this->sysColorService->allForSelect(),
            'equipeProjetPermissions' => $this->buildEntityPermissions('equipeProjet'),
            'mobilisationUas' => $this->mobilisationUaService->allForSelect(),
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjets' => $this->realisationProjetService->allForSelect(),
            'tacheAffectations' => $this->tacheAffectationService->allForSelect(),
            'realisationTachePermissions' => $this->buildEntityPermissions('realisationTache'),
            'affectationProjets' => $this->affectationProjetService->allForSelect(),
            'natureLivrables' => $this->natureLivrableService->allForSelect(),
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
