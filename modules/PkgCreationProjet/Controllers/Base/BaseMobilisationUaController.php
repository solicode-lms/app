<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgCreationProjet\App\Exports\MobilisationUaExport;
use Modules\PkgCreationProjet\App\Imports\MobilisationUaImport;
use Modules\PkgCreationProjet\App\Requests\MobilisationUaRequest;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Modules\PkgCreationProjet\Services\ProjetService;

/**
 * Contrôleur de base généré par Gapp pour l'entité MobilisationUa.
 *
 * @gapp-version V3
 */
class BaseMobilisationUaController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'mobilisationUa';
    protected string $viewPrefix = 'PkgCreationProjet::mobilisationUa';
    protected string $routePrefix = 'mobilisationUas';
    protected string $bulkIdsKey = 'mobilisationUa_ids';
    protected string $formRequestClass = MobilisationUaRequest::class;
    protected string $singularTranslationKey = 'PkgCreationProjet::mobilisationUa.singular';
    protected string $pluralTranslationKey = 'PkgCreationProjet::mobilisationUa.plural';

    protected array $filterableFields = ['unite_apprentissage_id', 'projet_id'];
    protected array $nullableFields = ['bareme_evaluation_prototype', 'bareme_evaluation_projet', 'criteres_evaluation_prototype', 'criteres_evaluation_projet'];
    protected array $defaultFormValues = [
        'unite_apprentissage_id' => '',
        'bareme_evaluation_prototype' => '',
        'bareme_evaluation_projet' => '',
        'criteres_evaluation_prototype' => '',
        'criteres_evaluation_projet' => '',
        'projet_id' => '',
    ];

    protected ?string $exportClass = MobilisationUaExport::class;
    protected ?string $importClass = MobilisationUaImport::class;

    protected MobilisationUaService $mobilisationUaService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected ProjetService $projetService;

    /**
     * Initialise les services nécessaires à l'entité MobilisationUa et à ses sélecteurs relationnels.
     */
    public function __construct(
        MobilisationUaService $mobilisationUaService,
        UniteApprentissageService $uniteApprentissageService,
        ProjetService $projetService
    ) {
        parent::__construct();
        $this->service = $mobilisationUaService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->projetService = $projetService;
    }

    /**
     * Crée un(e) mobilisationUa validé(e) par `MobilisationUaRequest` via `CrudController::handleStore()`.
     */
    public function store(MobilisationUaRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) mobilisationUa validé(e) par `MobilisationUaRequest` via `CrudController::handleUpdate()`.
     */
    public function update(MobilisationUaRequest $request, string $id)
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
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'projets' => $this->projetService->allForSelect(),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->mobilisationUaService->getRelationsSummary($item);
    }
}
