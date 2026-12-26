<?php
// Gapp v3



namespace Modules\PkgAbsences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAbsences\App\Exports\EmploiTempExport;
use Modules\PkgAbsences\App\Imports\EmploiTempImport;
use Modules\PkgAbsences\App\Requests\EmploiTempRequest;
use Modules\PkgAbsences\Services\EmploiTempService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FormateurService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EmploiTemp.
 *
 * @gapp-version V3
 */
class BaseEmploiTempController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'emploiTemp';
    protected string $viewPrefix = 'PkgAbsences::emploiTemp';
    protected string $routePrefix = 'emploiTemps';
    protected string $bulkIdsKey = 'emploiTemp_ids';
    protected string $formRequestClass = EmploiTempRequest::class;
    protected string $singularTranslationKey = 'PkgAbsences::emploiTemp.singular';
    protected string $pluralTranslationKey = 'PkgAbsences::emploiTemp.plural';

    protected array $filterableFields = ['formateur_id', 'annee_formation_id'];
    protected array $nullableFields = ['annee_formation_id', 'remarque'];
    protected array $booleanFields = ['est_actif', 'gestion_automatique_absence'];
    protected array $defaultFormValues = [
        'titre' => '',
        'date_debut' => '',
        'date_fin' => '',
        'formateur_id' => '',
        'annee_formation_id' => '',
        'remarque' => '',
        'est_actif' => false,
        'gestion_automatique_absence' => false,
    ];

    protected ?string $exportClass = EmploiTempExport::class;
    protected ?string $importClass = EmploiTempImport::class;

    protected EmploiTempService $emploiTempService;
    protected FormateurService $formateurService;
    protected AnneeFormationService $anneeFormationService;
    protected GroupeService $groupeService;

    /**
     * Initialise les services nécessaires à l'entité EmploiTemp et à ses sélecteurs relationnels.
     */
    public function __construct(
        EmploiTempService $emploiTempService,
        FormateurService $formateurService,
        AnneeFormationService $anneeFormationService,
        GroupeService $groupeService
    ) {
        parent::__construct();
        $this->service = $emploiTempService;
        $this->emploiTempService = $emploiTempService;
        $this->formateurService = $formateurService;
        $this->anneeFormationService = $anneeFormationService;
        $this->groupeService = $groupeService;
    }

    /**
     * Crée un(e) emploiTemp validé(e) par `EmploiTempRequest` via `CrudController::handleStore()`.
     */
    public function store(EmploiTempRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) emploiTemp validé(e) par `EmploiTempRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EmploiTempRequest $request, string $id)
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
            'formateurs' => $this->formateurService->allForSelect(),
            'anneeFormations' => $this->anneeFormationService->allForSelect(),
            'groupes' => $this->groupeService->allForSelect(),
            'seancePlanningPermissions' => $this->buildEntityPermissions('seancePlanning'),
            'seanceFormationPermissions' => $this->buildEntityPermissions('seanceFormation'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->emploiTempService->getRelationsSummary($item);
    }
}
