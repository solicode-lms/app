<?php
// Gapp v3



namespace Modules\PkgSessions\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgSessions\App\Exports\AlignementUaExport;
use Modules\PkgSessions\App\Imports\AlignementUaImport;
use Modules\PkgSessions\App\Requests\AlignementUaRequest;
use Modules\PkgSessions\Services\AlignementUaService;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité AlignementUa.
 *
 * @gapp-version V3
 */
class BaseAlignementUaController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'alignementUa';
    protected string $viewPrefix = 'PkgSessions::alignementUa';
    protected string $routePrefix = 'alignementUas';
    protected string $bulkIdsKey = 'alignementUa_ids';
    protected string $formRequestClass = AlignementUaRequest::class;
    protected string $singularTranslationKey = 'PkgSessions::alignementUa.singular';
    protected string $pluralTranslationKey = 'PkgSessions::alignementUa.plural';

    protected array $filterableFields = ['unite_apprentissage_id', 'session_formation_id'];
    protected array $nullableFields = ['session_formation_id', 'description'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'unite_apprentissage_id' => '',
        'session_formation_id' => '',
        'description' => '',
    ];

    protected ?string $exportClass = AlignementUaExport::class;
    protected ?string $importClass = AlignementUaImport::class;

    protected AlignementUaService $alignementUaService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected SessionFormationService $sessionFormationService;

    /**
     * Initialise les services nécessaires à l'entité AlignementUa et à ses sélecteurs relationnels.
     */
    public function __construct(
        AlignementUaService $alignementUaService,
        UniteApprentissageService $uniteApprentissageService,
        SessionFormationService $sessionFormationService
    ) {
        parent::__construct();
        $this->service = $alignementUaService;
        $this->alignementUaService = $alignementUaService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->sessionFormationService = $sessionFormationService;
    }

    /**
     * Crée un(e) alignementUa validé(e) par `AlignementUaRequest` via `CrudController::handleStore()`.
     */
    public function store(AlignementUaRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) alignementUa validé(e) par `AlignementUaRequest` via `CrudController::handleUpdate()`.
     */
    public function update(AlignementUaRequest $request, string $id)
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
            'uniteApprentissages' => $this->uniteApprentissageService->all(),
            'sessionFormations' => $this->sessionFormationService->all(),
        ];
    }
}
