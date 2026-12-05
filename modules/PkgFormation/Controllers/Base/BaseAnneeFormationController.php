<?php
// Gapp v3



namespace Modules\PkgFormation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgFormation\App\Exports\AnneeFormationExport;
use Modules\PkgFormation\App\Imports\AnneeFormationImport;
use Modules\PkgFormation\App\Requests\AnneeFormationRequest;
use Modules\PkgFormation\Services\AnneeFormationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité AnneeFormation.
 *
 * @gapp-version V3
 */
class BaseAnneeFormationController extends CrudController
{
    protected string $entitySlug = 'anneeFormation';
    protected string $viewPrefix = 'PkgFormation::anneeFormation';
    protected string $routePrefix = 'anneeFormations';
    protected string $bulkIdsKey = 'anneeFormation_ids';
    protected string $formRequestClass = AnneeFormationRequest::class;
    protected string $singularTranslationKey = 'PkgFormation::anneeFormation.singular';
    protected string $pluralTranslationKey = 'PkgFormation::anneeFormation.plural';

    protected array $defaultFormValues = [
        'titre' => '',
        'date_debut' => '',
        'date_fin' => '',
    ];

    protected ?string $exportClass = AnneeFormationExport::class;
    protected ?string $importClass = AnneeFormationImport::class;

    protected AnneeFormationService $anneeFormationService;

    /**
     * Initialise les services nécessaires à l'entité AnneeFormation et à ses sélecteurs relationnels.
     */
    public function __construct(
        AnneeFormationService $anneeFormationService
    ) {
        parent::__construct();
        $this->service = $anneeFormationService;
        $this->anneeFormationService = $anneeFormationService;
    }

    /**
     * Crée un(e) anneeFormation validé(e) par `AnneeFormationRequest` via `CrudController::handleStore()`.
     */
    public function store(AnneeFormationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) anneeFormation validé(e) par `AnneeFormationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(AnneeFormationRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->anneeFormationService->getRelationsSummary($item);
    }
}
