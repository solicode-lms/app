<?php
// Gapp v3



namespace Modules\PkgApprentissage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprentissage\App\Exports\RealisationUaProjetExport;
use Modules\PkgApprentissage\App\Imports\RealisationUaProjetImport;
use Modules\PkgApprentissage\App\Requests\RealisationUaProjetRequest;
use Modules\PkgApprentissage\Services\RealisationUaProjetService;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationUaProjet.
 *
 * @gapp-version V3
 */
class BaseRealisationUaProjetController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'realisationUaProjet';
    protected string $viewPrefix = 'PkgApprentissage::realisationUaProjet';
    protected string $routePrefix = 'realisationUaProjets';
    protected string $bulkIdsKey = 'realisationUaProjet_ids';
    protected string $formRequestClass = RealisationUaProjetRequest::class;
    protected string $singularTranslationKey = 'PkgApprentissage::realisationUaProjet.singular';
    protected string $pluralTranslationKey = 'PkgApprentissage::realisationUaProjet.plural';

    protected array $filterableFields = ['realisation_tache_id', 'realisation_ua_id'];
    protected array $nullableFields = ['note', 'remarque_formateur'];
    protected array $defaultFormValues = [
        'realisation_tache_id' => '',
        'realisation_ua_id' => '',
        'note' => '',
        'remarque_formateur' => '',
    ];

    protected ?string $exportClass = RealisationUaProjetExport::class;
    protected ?string $importClass = RealisationUaProjetImport::class;

    protected RealisationUaProjetService $realisationUaProjetService;
    protected RealisationTacheService $realisationTacheService;
    protected RealisationUaService $realisationUaService;

    /**
     * Initialise les services nécessaires à l'entité RealisationUaProjet et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationUaProjetService $realisationUaProjetService,
        RealisationTacheService $realisationTacheService,
        RealisationUaService $realisationUaService
    ) {
        parent::__construct();
        $this->service = $realisationUaProjetService;
        $this->realisationUaProjetService = $realisationUaProjetService;
        $this->realisationTacheService = $realisationTacheService;
        $this->realisationUaService = $realisationUaService;
    }

    /**
     * Crée un(e) realisationUaProjet validé(e) par `RealisationUaProjetRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationUaProjetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationUaProjet validé(e) par `RealisationUaProjetRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationUaProjetRequest $request, string $id)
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
        ];
    }
}
