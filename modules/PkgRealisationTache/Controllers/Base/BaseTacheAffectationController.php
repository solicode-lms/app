<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgEvaluateurs\Services\EvaluationRealisationProjetService;
use Modules\PkgQcm\Services\ReponseQcmService;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\App\Exports\TacheAffectationExport;
use Modules\PkgRealisationTache\App\Imports\TacheAffectationImport;
use Modules\PkgRealisationTache\App\Requests\TacheAffectationRequest;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité TacheAffectation.
 *
 * @gapp-version V3
 */
class BaseTacheAffectationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'tacheAffectation';
    protected string $viewPrefix = 'PkgRealisationTache::tacheAffectation';
    protected string $routePrefix = 'tacheAffectations';
    protected string $bulkIdsKey = 'tacheAffectation_ids';
    protected string $formRequestClass = TacheAffectationRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationTache::tacheAffectation.singular';
    protected string $pluralTranslationKey = 'PkgRealisationTache::tacheAffectation.plural';

    protected array $filterableFields = ['tache_id', 'affectation_projet_id'];
    protected array $nullableFields = ['seuil_live_coding', 'apprenant_live_coding_cache', 'date_fin_live_coding_collectif'];
    protected array $defaultFormValues = [
        'tache_id' => '',
        'affectation_projet_id' => '',
        'pourcentage_realisation_cache' => 0,
        'seuil_live_coding' => '',
        'apprenant_live_coding_cache' => '',
        'date_fin_live_coding_collectif' => '',
    ];

    protected ?string $exportClass = TacheAffectationExport::class;
    protected ?string $importClass = TacheAffectationImport::class;

    protected TacheAffectationService $tacheAffectationService;
    protected TacheService $tacheService;
    protected AffectationProjetService $affectationProjetService;
    protected RealisationProjetService $realisationProjetService;
    protected EvaluateurService $evaluateurService;
    protected EvaluationRealisationProjetService $evaluationRealisationProjetService;
    protected UserService $userService;
    protected ChapitreService $chapitreService;
    protected RealisationUaService $realisationUaService;
    protected ReponseQcmService $reponseQcmService;

    /**
     * Initialise les services nécessaires à l'entité TacheAffectation et à ses sélecteurs relationnels.
     */
    public function __construct(
        TacheAffectationService $tacheAffectationService,
        TacheService $tacheService,
        AffectationProjetService $affectationProjetService,
        RealisationProjetService $realisationProjetService,
        EvaluateurService $evaluateurService,
        EvaluationRealisationProjetService $evaluationRealisationProjetService,
        UserService $userService,
        ChapitreService $chapitreService,
        RealisationUaService $realisationUaService,
        ReponseQcmService $reponseQcmService
    ) {
        parent::__construct();
        $this->service = $tacheAffectationService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->tacheService = $tacheService;
        $this->affectationProjetService = $affectationProjetService;
        $this->realisationProjetService = $realisationProjetService;
        $this->evaluateurService = $evaluateurService;
        $this->evaluationRealisationProjetService = $evaluationRealisationProjetService;
        $this->userService = $userService;
        $this->chapitreService = $chapitreService;
        $this->realisationUaService = $realisationUaService;
        $this->reponseQcmService = $reponseQcmService;
    }

    /**
     * Crée un(e) tacheAffectation validé(e) par `TacheAffectationRequest` via `CrudController::handleStore()`.
     */
    public function store(TacheAffectationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) tacheAffectation validé(e) par `TacheAffectationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(TacheAffectationRequest $request, string $id)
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
            'taches' => $this->tacheService->allForSelect(),
            'affectationProjets' => $this->affectationProjetService->allForSelect(),
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjets' => $this->realisationProjetService->allForSelect(),
            'realisationTachePermissions' => $this->buildEntityPermissions('realisationTache'),
            'evaluateurs' => $this->evaluateurService->allForSelect(),
            'evaluationRealisationProjets' => $this->evaluationRealisationProjetService->allForSelect(),
            'evaluationRealisationTachePermissions' => $this->buildEntityPermissions('evaluationRealisationTache'),
            'users' => $this->userService->allForSelect(),
            'historiqueRealisationTachePermissions' => $this->buildEntityPermissions('historiqueRealisationTache'),
            'chapitres' => $this->chapitreService->allForSelect(),
            'etatRealisationChapitres' => EtatRealisationChapitre::with('sysColor')->orderBy('ordre')->get(),
            'realisationUas' => $this->realisationUaService->allForSelect(),
            'realisationChapitrePermissions' => $this->buildEntityPermissions('realisationChapitre'),
            'realisationUaProjetPermissions' => $this->buildEntityPermissions('realisationUaProjet'),
            'reponseQcms' => $this->reponseQcmService->allForSelect(),
            'realisationUaPrototypePermissions' => $this->buildEntityPermissions('realisationUaPrototype'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->tacheAffectationService->getRelationsSummary($item);
    }
}
