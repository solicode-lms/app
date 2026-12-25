<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgRealisationTache\App\Exports\LiveCodingExport;
use Modules\PkgRealisationTache\App\Imports\LiveCodingImport;
use Modules\PkgRealisationTache\App\Requests\LiveCodingRequest;
use Modules\PkgRealisationTache\Services\LiveCodingService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité LiveCoding.
 *
 * @gapp-version V3
 */
class BaseLiveCodingController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'liveCoding';
    protected string $viewPrefix = 'PkgRealisationTache::liveCoding';
    protected string $routePrefix = 'liveCodings';
    protected string $bulkIdsKey = 'liveCoding_ids';
    protected string $formRequestClass = LiveCodingRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationTache::liveCoding.singular';
    protected string $pluralTranslationKey = 'PkgRealisationTache::liveCoding.plural';

    protected array $filterableFields = ['realisation_tache_id'];
    protected array $nullableFields = ['commentaire'];
    protected array $booleanFields = ['est_valide'];
    protected array $defaultFormValues = [
        'realisation_tache_id' => '',
        'tentative' => '',
        'est_valide' => false,
        'date_passage' => '',
        'commentaire' => '',
    ];

    protected ?string $exportClass = LiveCodingExport::class;
    protected ?string $importClass = LiveCodingImport::class;

    protected LiveCodingService $liveCodingService;
    protected RealisationTacheService $realisationTacheService;

    /**
     * Initialise les services nécessaires à l'entité LiveCoding et à ses sélecteurs relationnels.
     */
    public function __construct(
        LiveCodingService $liveCodingService,
        RealisationTacheService $realisationTacheService
    ) {
        parent::__construct();
        $this->service = $liveCodingService;
        $this->liveCodingService = $liveCodingService;
        $this->realisationTacheService = $realisationTacheService;
    }

    /**
     * Crée un(e) liveCoding validé(e) par `LiveCodingRequest` via `CrudController::handleStore()`.
     */
    public function store(LiveCodingRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) liveCoding validé(e) par `LiveCodingRequest` via `CrudController::handleUpdate()`.
     */
    public function update(LiveCodingRequest $request, string $id)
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
            'realisationTaches' => $this->realisationTacheService->all(),
        ];
    }
}
