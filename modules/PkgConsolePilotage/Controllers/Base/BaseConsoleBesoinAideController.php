<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgConsolePilotage\App\Requests\ConsoleBesoinAideRequest;
use Modules\PkgConsolePilotage\Services\ConsoleBesoinAideService;

/**
 * Contrôleur de base généré par Gapp pour l'entité ConsoleBesoinAide.
 *
 * @gapp-version V3
 */
class BaseConsoleBesoinAideController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'consoleBesoinAide';
    protected string $viewPrefix = 'PkgConsolePilotage::consoleBesoinAide';
    protected string $routePrefix = 'consoleBesoinAides';
    protected string $bulkIdsKey = 'consoleBesoinAide_ids';
    protected string $formRequestClass = ConsoleBesoinAideRequest::class;
    protected string $singularTranslationKey = 'PkgConsolePilotage::consoleBesoinAide.singular';
    protected string $pluralTranslationKey = 'PkgConsolePilotage::consoleBesoinAide.plural';

    protected array $filterableFields = ['source', 'etat_code'];
    protected array $nullableFields = ['tache_titre', 'source', 'etat_code', 'priority_score'];
    protected array $defaultFormValues = [
        'apprenant_nom' => '',
        'tache_titre' => '',
        'source' => '',
        'etat_code' => '',
        'priority_score' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected ConsoleBesoinAideService $consoleBesoinAideService;

    /**
     * Initialise les services nécessaires à l'entité ConsoleBesoinAide et à ses sélecteurs relationnels.
     */
    public function __construct(
        ConsoleBesoinAideService $consoleBesoinAideService
    ) {
        parent::__construct();
        $this->service = $consoleBesoinAideService;
        $this->consoleBesoinAideService = $consoleBesoinAideService;
    }

    /**
     * Crée un(e) consoleBesoinAide validé(e) par `ConsoleBesoinAideRequest` via `CrudController::handleStore()`.
     */
    public function store(ConsoleBesoinAideRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) consoleBesoinAide validé(e) par `ConsoleBesoinAideRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ConsoleBesoinAideRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }
}
