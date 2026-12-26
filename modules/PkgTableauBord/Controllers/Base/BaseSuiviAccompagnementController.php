<?php
// Gapp v3



namespace Modules\PkgTableauBord\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgTableauBord\App\Exports\SuiviAccompagnementExport;
use Modules\PkgTableauBord\App\Imports\SuiviAccompagnementImport;
use Modules\PkgTableauBord\App\Requests\SuiviAccompagnementRequest;
use Modules\PkgTableauBord\Services\SuiviAccompagnementService;

/**
 * Contrôleur de base généré par Gapp pour l'entité SuiviAccompagnement.
 *
 * @gapp-version V3
 */
class BaseSuiviAccompagnementController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'suiviAccompagnement';
    protected string $viewPrefix = 'PkgTableauBord::suiviAccompagnement';
    protected string $routePrefix = 'suiviAccompagnements';
    protected string $bulkIdsKey = 'suiviAccompagnement_ids';
    protected string $formRequestClass = SuiviAccompagnementRequest::class;
    protected string $singularTranslationKey = 'PkgTableauBord::suiviAccompagnement.singular';
    protected string $pluralTranslationKey = 'PkgTableauBord::suiviAccompagnement.plural';

    protected array $filterableFields = ['realisation_tache_id', 'type_remediation', 'formateur_id', 'est_traite'];
    protected array $nullableFields = ['diagnostic', 'traite_le', 'constat_accompagnement'];
    protected array $booleanFields = ['est_traite', 'est_resolu'];
    protected array $defaultFormValues = [
        'realisation_tache_id' => '',
        'type_remediation' => '',
        'formateur_id' => '',
        'est_traite' => false,
        'diagnostic' => '',
        'traite_le' => '',
        'constat_accompagnement' => '',
    ];

    protected ?string $exportClass = SuiviAccompagnementExport::class;
    protected ?string $importClass = SuiviAccompagnementImport::class;

    protected SuiviAccompagnementService $suiviAccompagnementService;
    protected RealisationTacheService $realisationTacheService;
    protected FormateurService $formateurService;

    /**
     * Initialise les services nécessaires à l'entité SuiviAccompagnement et à ses sélecteurs relationnels.
     */
    public function __construct(
        SuiviAccompagnementService $suiviAccompagnementService,
        RealisationTacheService $realisationTacheService,
        FormateurService $formateurService
    ) {
        parent::__construct();
        $this->service = $suiviAccompagnementService;
        $this->suiviAccompagnementService = $suiviAccompagnementService;
        $this->realisationTacheService = $realisationTacheService;
        $this->formateurService = $formateurService;
    }

    /**
     * Crée un(e) suiviAccompagnement validé(e) par `SuiviAccompagnementRequest` via `CrudController::handleStore()`.
     */
    public function store(SuiviAccompagnementRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) suiviAccompagnement validé(e) par `SuiviAccompagnementRequest` via `CrudController::handleUpdate()`.
     */
    public function update(SuiviAccompagnementRequest $request, string $id)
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
            'formateurs' => $this->formateurService->allForSelect(),
        ];
    }
}
