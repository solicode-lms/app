<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgConsolePilotage\App\Requests\ConsoleValidationFileRequest;
use Modules\PkgConsolePilotage\Services\ConsoleValidationFileService;

/**
 * Contrôleur de base généré par Gapp pour l'entité ConsoleValidationFile.
 *
 * @gapp-version V3
 */
class BaseConsoleValidationFileController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'consoleValidationFile';
    protected string $viewPrefix = 'PkgConsolePilotage::consoleValidationFile';
    protected string $routePrefix = 'consoleValidationFiles';
    protected string $bulkIdsKey = 'consoleValidationFile_ids';
    protected string $formRequestClass = ConsoleValidationFileRequest::class;
    protected string $singularTranslationKey = 'PkgConsolePilotage::consoleValidationFile.singular';
    protected string $pluralTranslationKey = 'PkgConsolePilotage::consoleValidationFile.plural';

    protected array $filterableFields = ['priorite', 'is_over_48h'];
    protected array $nullableFields = ['tache_titre', 'priorite', 'pairs_eligibles_count', 'priority_score'];
    protected array $booleanFields = ['is_over_48h'];
    protected array $defaultFormValues = [
        'apprenant_nom' => '',
        'tache_titre' => '',
        'priorite' => '',
        'pairs_eligibles_count' => '',
        'is_over_48h' => false,
        'priority_score' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected ConsoleValidationFileService $consoleValidationFileService;

    /**
     * Initialise les services nécessaires à l'entité ConsoleValidationFile et à ses sélecteurs relationnels.
     */
    public function __construct(
        ConsoleValidationFileService $consoleValidationFileService
    ) {
        parent::__construct();
        $this->service = $consoleValidationFileService;
        $this->consoleValidationFileService = $consoleValidationFileService;
    }

    /**
     * Crée un(e) consoleValidationFile validé(e) par `ConsoleValidationFileRequest` via `CrudController::handleStore()`.
     */
    public function store(ConsoleValidationFileRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) consoleValidationFile validé(e) par `ConsoleValidationFileRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ConsoleValidationFileRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }
}
