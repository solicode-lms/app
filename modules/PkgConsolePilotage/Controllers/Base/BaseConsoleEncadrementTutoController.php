<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgConsolePilotage\App\Requests\ConsoleEncadrementTutoRequest;
use Modules\PkgConsolePilotage\Services\ConsoleEncadrementTutoService;

/**
 * Contrôleur de base généré par Gapp pour l'entité ConsoleEncadrementTuto.
 *
 * @gapp-version V3
 */
class BaseConsoleEncadrementTutoController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'consoleEncadrementTuto';
    protected string $viewPrefix = 'PkgConsolePilotage::consoleEncadrementTuto';
    protected string $routePrefix = 'consoleEncadrementTutos';
    protected string $bulkIdsKey = 'consoleEncadrementTuto_ids';
    protected string $formRequestClass = ConsoleEncadrementTutoRequest::class;
    protected string $singularTranslationKey = 'PkgConsolePilotage::consoleEncadrementTuto.singular';
    protected string $pluralTranslationKey = 'PkgConsolePilotage::consoleEncadrementTuto.plural';

    protected array $filterableFields = ['etat_code'];
    protected array $nullableFields = ['etat_code', 'tache_titre', 'date_debut_label', 'priority_score'];
    protected array $defaultFormValues = [
        'apprenant_nom' => '',
        'etat_code' => '',
        'tache_titre' => '',
        'date_debut_label' => '',
        'priority_score' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected ConsoleEncadrementTutoService $consoleEncadrementTutoService;

    /**
     * Initialise les services nécessaires à l'entité ConsoleEncadrementTuto et à ses sélecteurs relationnels.
     */
    public function __construct(
        ConsoleEncadrementTutoService $consoleEncadrementTutoService
    ) {
        parent::__construct();
        $this->service = $consoleEncadrementTutoService;
        $this->consoleEncadrementTutoService = $consoleEncadrementTutoService;
    }

    /**
     * Crée un(e) consoleEncadrementTuto validé(e) par `ConsoleEncadrementTutoRequest` via `CrudController::handleStore()`.
     */
    public function store(ConsoleEncadrementTutoRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) consoleEncadrementTuto validé(e) par `ConsoleEncadrementTutoRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ConsoleEncadrementTutoRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }
}
