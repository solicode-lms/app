<?php
// Gapp v3



namespace Modules\PkgFormation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgFormation\App\Exports\FiliereExport;
use Modules\PkgFormation\App\Imports\FiliereImport;
use Modules\PkgFormation\App\Requests\FiliereRequest;
use Modules\PkgFormation\Services\FiliereService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Filiere.
 *
 * @gapp-version V3
 */
class BaseFiliereController extends CrudController
{
    protected string $entitySlug = 'filiere';
    protected string $viewPrefix = 'PkgFormation::filiere';
    protected string $routePrefix = 'filieres';
    protected string $bulkIdsKey = 'filiere_ids';
    protected string $formRequestClass = FiliereRequest::class;
    protected string $singularTranslationKey = 'PkgFormation::filiere.singular';
    protected string $pluralTranslationKey = 'PkgFormation::filiere.plural';

    protected array $nullableFields = ['nom', 'description'];
    protected array $defaultFormValues = [
        'code' => '',
        'nom' => '',
        'description' => '',
    ];

    protected ?string $exportClass = FiliereExport::class;
    protected ?string $importClass = FiliereImport::class;

    protected FiliereService $filiereService;

    /**
     * Initialise les services nécessaires à l'entité Filiere et à ses sélecteurs relationnels.
     */
    public function __construct(
        FiliereService $filiereService
    ) {
        parent::__construct();
        $this->service = $filiereService;
        $this->filiereService = $filiereService;
    }

    /**
     * Crée un(e) filiere validé(e) par `FiliereRequest` via `CrudController::handleStore()`.
     */
    public function store(FiliereRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) filiere validé(e) par `FiliereRequest` via `CrudController::handleUpdate()`.
     */
    public function update(FiliereRequest $request, string $id)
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
            'modulePermissions' => $this->buildEntityPermissions('module'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->filiereService->getRelationsSummary($item);
    }
}
