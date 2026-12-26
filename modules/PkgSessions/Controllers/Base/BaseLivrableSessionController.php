<?php
// Gapp v3



namespace Modules\PkgSessions\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCreationProjet\Services\NatureLivrableService;
use Modules\PkgSessions\App\Exports\LivrableSessionExport;
use Modules\PkgSessions\App\Imports\LivrableSessionImport;
use Modules\PkgSessions\App\Requests\LivrableSessionRequest;
use Modules\PkgSessions\Services\LivrableSessionService;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité LivrableSession.
 *
 * @gapp-version V3
 */
class BaseLivrableSessionController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'livrableSession';
    protected string $viewPrefix = 'PkgSessions::livrableSession';
    protected string $routePrefix = 'livrableSessions';
    protected string $bulkIdsKey = 'livrableSession_ids';
    protected string $formRequestClass = LivrableSessionRequest::class;
    protected string $singularTranslationKey = 'PkgSessions::livrableSession.singular';
    protected string $pluralTranslationKey = 'PkgSessions::livrableSession.plural';

    protected array $filterableFields = ['session_formation_id', 'nature_livrable_id'];
    protected array $nullableFields = ['description', 'nature_livrable_id'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'titre' => '',
        'description' => '',
        'session_formation_id' => '',
        'nature_livrable_id' => '',
    ];

    protected ?string $exportClass = LivrableSessionExport::class;
    protected ?string $importClass = LivrableSessionImport::class;

    protected LivrableSessionService $livrableSessionService;
    protected SessionFormationService $sessionFormationService;
    protected NatureLivrableService $natureLivrableService;

    /**
     * Initialise les services nécessaires à l'entité LivrableSession et à ses sélecteurs relationnels.
     */
    public function __construct(
        LivrableSessionService $livrableSessionService,
        SessionFormationService $sessionFormationService,
        NatureLivrableService $natureLivrableService
    ) {
        parent::__construct();
        $this->service = $livrableSessionService;
        $this->livrableSessionService = $livrableSessionService;
        $this->sessionFormationService = $sessionFormationService;
        $this->natureLivrableService = $natureLivrableService;
    }

    /**
     * Crée un(e) livrableSession validé(e) par `LivrableSessionRequest` via `CrudController::handleStore()`.
     */
    public function store(LivrableSessionRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) livrableSession validé(e) par `LivrableSessionRequest` via `CrudController::handleUpdate()`.
     */
    public function update(LivrableSessionRequest $request, string $id)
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
            'sessionFormations' => $this->sessionFormationService->all(),
            'natureLivrables' => $this->natureLivrableService->all(),
        ];
    }
}
