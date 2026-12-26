<?php
// Gapp v3



namespace Modules\PkgApprentissage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprentissage\App\Exports\RealisationUaPrototypeExport;
use Modules\PkgApprentissage\App\Imports\RealisationUaPrototypeImport;
use Modules\PkgApprentissage\App\Requests\RealisationUaPrototypeRequest;
use Modules\PkgApprentissage\Services\RealisationUaPrototypeService;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgQcm\Services\ReponseQcmService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationUaPrototype.
 *
 * @gapp-version V3
 */
class BaseRealisationUaPrototypeController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'realisationUaPrototype';
    protected string $viewPrefix = 'PkgApprentissage::realisationUaPrototype';
    protected string $routePrefix = 'realisationUaPrototypes';
    protected string $bulkIdsKey = 'realisationUaPrototype_ids';
    protected string $formRequestClass = RealisationUaPrototypeRequest::class;
    protected string $singularTranslationKey = 'PkgApprentissage::realisationUaPrototype.singular';
    protected string $pluralTranslationKey = 'PkgApprentissage::realisationUaPrototype.plural';

    protected array $filterableFields = ['RealisationTache.RealisationProjet.Affectation_projet_id', 'realisation_tache_id', 'realisation_ua_id'];
    protected array $nullableFields = ['note', 'remarque_formateur', 'date_debut', 'date_fin', 'note_qcm', 'barem_qcm'];
    protected array $defaultFormValues = [
        'realisation_tache_id' => '',
        'realisation_ua_id' => '',
        'bareme' => '',
        'note' => '',
        'remarque_formateur' => '',
        'date_debut' => '',
        'date_fin' => '',
        'note_qcm' => '',
        'reponseQcms' => [],
        'barem_qcm' => '',
    ];

    protected ?string $exportClass = RealisationUaPrototypeExport::class;
    protected ?string $importClass = RealisationUaPrototypeImport::class;

    protected RealisationUaPrototypeService $realisationUaPrototypeService;
    protected RealisationTacheService $realisationTacheService;
    protected RealisationUaService $realisationUaService;
    protected ReponseQcmService $reponseQcmService;

    /**
     * Initialise les services nécessaires à l'entité RealisationUaPrototype et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationUaPrototypeService $realisationUaPrototypeService,
        RealisationTacheService $realisationTacheService,
        RealisationUaService $realisationUaService,
        ReponseQcmService $reponseQcmService
    ) {
        parent::__construct();
        $this->service = $realisationUaPrototypeService;
        $this->realisationUaPrototypeService = $realisationUaPrototypeService;
        $this->realisationTacheService = $realisationTacheService;
        $this->realisationUaService = $realisationUaService;
        $this->reponseQcmService = $reponseQcmService;
    }

    /**
     * Crée un(e) realisationUaPrototype validé(e) par `RealisationUaPrototypeRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationUaPrototypeRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationUaPrototype validé(e) par `RealisationUaPrototypeRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationUaPrototypeRequest $request, string $id)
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
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'realisationUas' => $this->realisationUaService->allForSelect(),
            'reponseQcms' => $this->reponseQcmService->allForSelect(),
        ];
    }
}
