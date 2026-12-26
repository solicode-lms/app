<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgEvaluateurs\Services\EvaluationRealisationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\App\Exports\RealisationTacheExport;
use Modules\PkgRealisationTache\App\Imports\RealisationTacheImport;
use Modules\PkgRealisationTache\App\Requests\RealisationTacheRequest;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationTache.
 *
 * @gapp-version V3
 */
class BaseRealisationTacheController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'realisationTache';
    protected string $viewPrefix = 'PkgRealisationTache::realisationTache';
    protected string $routePrefix = 'realisationTaches';
    protected string $bulkIdsKey = 'realisationTache_ids';
    protected string $formRequestClass = RealisationTacheRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationTache::realisationTache.singular';
    protected string $pluralTranslationKey = 'PkgRealisationTache::realisationTache.plural';

    protected array $filterableFields = ['tache_id', 'etat_realisation_tache_id', 'realisation_projet_id', 'tache_affectation_id'];
    protected array $nullableFields = ['remarque_evaluateur', 'note', 'remarques_formateur', 'remarques_apprenant'];
    protected array $booleanFields = ['is_live_coding'];
    protected array $defaultFormValues = [
        'tache_id' => '',
        'etat_realisation_tache_id' => '',
        'remarque_evaluateur' => '',
        'note' => '',
        'is_live_coding' => false,
        'remarques_formateur' => '',
        'remarques_apprenant' => '',
    ];

    protected ?string $exportClass = RealisationTacheExport::class;
    protected ?string $importClass = RealisationTacheImport::class;

    protected RealisationTacheService $realisationTacheService;
    protected TacheService $tacheService;
    protected EtatRealisationTacheService $etatRealisationTacheService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheAffectationService $tacheAffectationService;
    protected EvaluateurService $evaluateurService;
    protected EvaluationRealisationProjetService $evaluationRealisationProjetService;
    protected UserService $userService;

    /**
     * Initialise les services nécessaires à l'entité RealisationTache et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationTacheService $realisationTacheService,
        TacheService $tacheService,
        EtatRealisationTacheService $etatRealisationTacheService,
        RealisationProjetService $realisationProjetService,
        TacheAffectationService $tacheAffectationService,
        EvaluateurService $evaluateurService,
        EvaluationRealisationProjetService $evaluationRealisationProjetService,
        UserService $userService
    ) {
        parent::__construct();
        $this->service = $realisationTacheService;
        $this->realisationTacheService = $realisationTacheService;
        $this->tacheService = $tacheService;
        $this->etatRealisationTacheService = $etatRealisationTacheService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->evaluateurService = $evaluateurService;
        $this->evaluationRealisationProjetService = $evaluationRealisationProjetService;
        $this->userService = $userService;
    }

    /**
     * Crée un(e) realisationTache validé(e) par `RealisationTacheRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationTacheRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationTache validé(e) par `RealisationTacheRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationTacheRequest $request, string $id)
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
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjets' => $this->realisationProjetService->allForSelect(),
            'tacheAffectations' => $this->tacheAffectationService->allForSelect(),
            'evaluateurs' => $this->evaluateurService->allForSelect(),
            'evaluationRealisationProjets' => $this->evaluationRealisationProjetService->allForSelect(),
            'evaluationRealisationTachePermissions' => $this->buildEntityPermissions('evaluationRealisationTache'),
            'users' => $this->userService->allForSelect(),
            'historiqueRealisationTachePermissions' => $this->buildEntityPermissions('historiqueRealisationTache'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->realisationTacheService->getRelationsSummary($item);
    }
}
