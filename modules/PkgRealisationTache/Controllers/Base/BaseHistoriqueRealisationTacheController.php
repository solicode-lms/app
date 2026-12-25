<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgRealisationTache\App\Exports\HistoriqueRealisationTacheExport;
use Modules\PkgRealisationTache\App\Imports\HistoriqueRealisationTacheImport;
use Modules\PkgRealisationTache\App\Requests\HistoriqueRealisationTacheRequest;
use Modules\PkgRealisationTache\Services\HistoriqueRealisationTacheService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité HistoriqueRealisationTache.
 *
 * @gapp-version V3
 */
class BaseHistoriqueRealisationTacheController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'historiqueRealisationTache';
    protected string $viewPrefix = 'PkgRealisationTache::historiqueRealisationTache';
    protected string $routePrefix = 'historiqueRealisationTaches';
    protected string $bulkIdsKey = 'historiqueRealisationTache_ids';
    protected string $formRequestClass = HistoriqueRealisationTacheRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationTache::historiqueRealisationTache.singular';
    protected string $pluralTranslationKey = 'PkgRealisationTache::historiqueRealisationTache.plural';

    protected array $filterableFields = ['realisation_tache_id', 'user_id'];
    protected array $nullableFields = ['user_id'];
    protected array $booleanFields = ['isFeedback'];
    protected array $defaultFormValues = [
        'changement' => '',
        'dateModification' => '',
        'realisation_tache_id' => '',
        'user_id' => '',
        'isFeedback' => false,
    ];

    protected ?string $exportClass = HistoriqueRealisationTacheExport::class;
    protected ?string $importClass = HistoriqueRealisationTacheImport::class;

    protected HistoriqueRealisationTacheService $historiqueRealisationTacheService;
    protected RealisationTacheService $realisationTacheService;
    protected UserService $userService;

    /**
     * Initialise les services nécessaires à l'entité HistoriqueRealisationTache et à ses sélecteurs relationnels.
     */
    public function __construct(
        HistoriqueRealisationTacheService $historiqueRealisationTacheService,
        RealisationTacheService $realisationTacheService,
        UserService $userService
    ) {
        parent::__construct();
        $this->service = $historiqueRealisationTacheService;
        $this->historiqueRealisationTacheService = $historiqueRealisationTacheService;
        $this->realisationTacheService = $realisationTacheService;
        $this->userService = $userService;
    }

    /**
     * Crée un(e) historiqueRealisationTache validé(e) par `HistoriqueRealisationTacheRequest` via `CrudController::handleStore()`.
     */
    public function store(HistoriqueRealisationTacheRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) historiqueRealisationTache validé(e) par `HistoriqueRealisationTacheRequest` via `CrudController::handleUpdate()`.
     */
    public function update(HistoriqueRealisationTacheRequest $request, string $id)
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
            'realisationTaches' => $this->realisationTacheService->all(),
            'users' => $this->userService->all(),
        ];
    }
}
