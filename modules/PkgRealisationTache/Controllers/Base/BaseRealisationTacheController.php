<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgQcm\Services\ReponseQcmService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\App\Exports\RealisationTacheExport;
use Modules\PkgRealisationTache\App\Imports\RealisationTacheImport;
use Modules\PkgRealisationTache\App\Requests\RealisationTacheRequest;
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

    protected array $filterableFields = ['realisation_projet_id', 'tache_id', 'etat_realisation_tache_id', 'tache_affectation_id'];
    protected array $nullableFields = ['note', 'remarque_evaluateur'];
    protected array $booleanFields = ['is_parallel_allowed', 'is_live_coding', 'is_rattrapage'];
    protected array $defaultFormValues = [
        'is_parallel_allowed' => false,
        'tache_id' => '',
        'etat_realisation_tache_id' => '',
        'note' => '',
        'is_live_coding' => false,
        'is_rattrapage' => false,
        'remarque_evaluateur' => '',
    ];

    protected ?string $exportClass = RealisationTacheExport::class;
    protected ?string $importClass = RealisationTacheImport::class;

    protected RealisationTacheService $realisationTacheService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheService $tacheService;
    protected EtatRealisationTacheService $etatRealisationTacheService;
    protected TacheAffectationService $tacheAffectationService;
    protected UserService $userService;
    protected RealisationUaService $realisationUaService;
    protected ReponseQcmService $reponseQcmService;

    /**
     * Initialise les services nécessaires à l'entité RealisationTache et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationTacheService $realisationTacheService,
        RealisationProjetService $realisationProjetService,
        TacheService $tacheService,
        EtatRealisationTacheService $etatRealisationTacheService,
        TacheAffectationService $tacheAffectationService,
        UserService $userService,
        RealisationUaService $realisationUaService,
        ReponseQcmService $reponseQcmService
    ) {
        parent::__construct();
        $this->service = $realisationTacheService;
        $this->realisationTacheService = $realisationTacheService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheService = $tacheService;
        $this->etatRealisationTacheService = $etatRealisationTacheService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->userService = $userService;
        $this->realisationUaService = $realisationUaService;
        $this->reponseQcmService = $reponseQcmService;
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
            'realisationProjets' => $this->realisationProjetService->allForSelect(),
            'taches' => $this->tacheService->allForSelect(),
            'etatRealisationTaches' => $this->etatRealisationTacheService->allForSelect(),
            'tacheAffectations' => $this->tacheAffectationService->allForSelect(),
            'users' => $this->userService->allForSelect(),
            'historiqueRealisationTachePermissions' => $this->buildEntityPermissions('historiqueRealisationTache'),
            'realisationUas' => $this->realisationUaService->allForSelect(),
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
        return $this->realisationTacheService->getRelationsSummary($item);
    }
}
