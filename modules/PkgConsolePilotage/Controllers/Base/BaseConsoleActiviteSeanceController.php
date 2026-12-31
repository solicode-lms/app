<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgConsolePilotage\App\Requests\ConsoleActiviteSeanceRequest;
use Modules\PkgConsolePilotage\Services\ConsoleActiviteSeanceService;

/**
 * Contrôleur de base généré par Gapp pour l'entité ConsoleActiviteSeance.
 *
 * @gapp-version V3
 */
class BaseConsoleActiviteSeanceController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'consoleActiviteSeance';
    protected string $viewPrefix = 'PkgConsolePilotage::consoleActiviteSeance';
    protected string $routePrefix = 'consoleActiviteSeances';
    protected string $bulkIdsKey = 'consoleActiviteSeance_ids';
    protected string $formRequestClass = ConsoleActiviteSeanceRequest::class;
    protected string $singularTranslationKey = 'PkgConsolePilotage::consoleActiviteSeance.singular';
    protected string $pluralTranslationKey = 'PkgConsolePilotage::consoleActiviteSeance.plural';

    protected array $filterableFields = ['parcours_code', 'statut_code', 'is_urgent'];
    protected array $nullableFields = ['parcours_code', 'tache_titre', 'statut_code', 'priority_score'];
    protected array $booleanFields = ['is_urgent'];
    protected array $defaultFormValues = [
        'apprenant_nom' => '',
        'parcours_code' => '',
        'tache_titre' => '',
        'statut_code' => '',
        'priority_score' => '',
        'is_urgent' => false,
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected ConsoleActiviteSeanceService $consoleActiviteSeanceService;

    /**
     * Initialise les services nécessaires à l'entité ConsoleActiviteSeance et à ses sélecteurs relationnels.
     */
    public function __construct(
        ConsoleActiviteSeanceService $consoleActiviteSeanceService
    ) {
        parent::__construct();
        $this->service = $consoleActiviteSeanceService;
        $this->consoleActiviteSeanceService = $consoleActiviteSeanceService;
    }

    /**
     * Crée un(e) consoleActiviteSeance validé(e) par `ConsoleActiviteSeanceRequest` via `CrudController::handleStore()`.
     */
    public function store(ConsoleActiviteSeanceRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) consoleActiviteSeance validé(e) par `ConsoleActiviteSeanceRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ConsoleActiviteSeanceRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }
}
