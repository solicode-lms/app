<?php
// Gapp v3



namespace Modules\PkgFormation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgFormation\App\Exports\SpecialiteExport;
use Modules\PkgFormation\App\Imports\SpecialiteImport;
use Modules\PkgFormation\App\Requests\SpecialiteRequest;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgFormation\Services\SpecialiteService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Specialite.
 *
 * @gapp-version V3
 */
class BaseSpecialiteController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'specialite';
    protected string $viewPrefix = 'PkgFormation::specialite';
    protected string $routePrefix = 'specialites';
    protected string $bulkIdsKey = 'specialite_ids';
    protected string $formRequestClass = SpecialiteRequest::class;
    protected string $singularTranslationKey = 'PkgFormation::specialite.singular';
    protected string $pluralTranslationKey = 'PkgFormation::specialite.plural';

    protected array $filterableFields = ['formateur_id'];
    protected array $nullableFields = ['description'];
    protected array $defaultFormValues = [
        'nom' => '',
        'description' => '',
        'formateurs' => [],
    ];

    protected ?string $exportClass = SpecialiteExport::class;
    protected ?string $importClass = SpecialiteImport::class;

    protected SpecialiteService $specialiteService;
    protected FormateurService $formateurService;

    /**
     * Initialise les services nécessaires à l'entité Specialite et à ses sélecteurs relationnels.
     */
    public function __construct(
        SpecialiteService $specialiteService,
        FormateurService $formateurService
    ) {
        parent::__construct();
        $this->service = $specialiteService;
        $this->specialiteService = $specialiteService;
        $this->formateurService = $formateurService;
    }

    /**
     * Crée un(e) specialite validé(e) par `SpecialiteRequest` via `CrudController::handleStore()`.
     */
    public function store(SpecialiteRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) specialite validé(e) par `SpecialiteRequest` via `CrudController::handleUpdate()`.
     */
    public function update(SpecialiteRequest $request, string $id)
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
            'formateurs' => $this->formateurService->all(),
        ];
    }
}
