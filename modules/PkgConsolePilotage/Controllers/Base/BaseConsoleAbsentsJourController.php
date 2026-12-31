<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgConsolePilotage\App\Requests\ConsoleAbsentsJourRequest;
use Modules\PkgConsolePilotage\Services\ConsoleAbsentsJourService;

/**
 * Contrôleur de base généré par Gapp pour l'entité ConsoleAbsentsJour.
 *
 * @gapp-version V3
 */
class BaseConsoleAbsentsJourController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'consoleAbsentsJour';
    protected string $viewPrefix = 'PkgConsolePilotage::consoleAbsentsJour';
    protected string $routePrefix = 'consoleAbsentsJours';
    protected string $bulkIdsKey = 'consoleAbsentsJour_ids';
    protected string $formRequestClass = ConsoleAbsentsJourRequest::class;
    protected string $singularTranslationKey = 'PkgConsolePilotage::consoleAbsentsJour.singular';
    protected string $pluralTranslationKey = 'PkgConsolePilotage::consoleAbsentsJour.plural';

    protected array $filterableFields = ['est_cloturee'];
    protected array $nullableFields = ['groupe_nom', 'absents_count', 'non_valides_count', 'priority_score'];
    protected array $booleanFields = ['est_cloturee'];
    protected array $defaultFormValues = [
        'code_seance' => '',
        'groupe_nom' => '',
        'est_cloturee' => false,
        'absents_count' => '',
        'non_valides_count' => '',
        'priority_score' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected ConsoleAbsentsJourService $consoleAbsentsJourService;

    /**
     * Initialise les services nécessaires à l'entité ConsoleAbsentsJour et à ses sélecteurs relationnels.
     */
    public function __construct(
        ConsoleAbsentsJourService $consoleAbsentsJourService
    ) {
        parent::__construct();
        $this->service = $consoleAbsentsJourService;
        $this->consoleAbsentsJourService = $consoleAbsentsJourService;
    }

    /**
     * Crée un(e) consoleAbsentsJour validé(e) par `ConsoleAbsentsJourRequest` via `CrudController::handleStore()`.
     */
    public function store(ConsoleAbsentsJourRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) consoleAbsentsJour validé(e) par `ConsoleAbsentsJourRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ConsoleAbsentsJourRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }
}
