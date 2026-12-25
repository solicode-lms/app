<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgRealisationTache\App\Exports\RevisionTacheExport;
use Modules\PkgRealisationTache\App\Imports\RevisionTacheImport;
use Modules\PkgRealisationTache\App\Requests\RevisionTacheRequest;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\RevisionTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RevisionTache.
 *
 * @gapp-version V3
 */
class BaseRevisionTacheController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'revisionTache';
    protected string $viewPrefix = 'PkgRealisationTache::revisionTache';
    protected string $routePrefix = 'revisionTaches';
    protected string $bulkIdsKey = 'revisionTache_ids';
    protected string $formRequestClass = RevisionTacheRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationTache::revisionTache.singular';
    protected string $pluralTranslationKey = 'PkgRealisationTache::revisionTache.plural';

    protected array $filterableFields = ['realisation_tache_id'];
    protected array $nullableFields = ['message_formateur', 'date_soumission', 'date_validation'];
    protected array $booleanFields = ['est_valide'];
    protected array $defaultFormValues = [
        'realisation_tache_id' => '',
        'tentative' => '',
        'date_demande' => '',
        'message_formateur' => '',
        'date_soumission' => '',
        'date_validation' => '',
        'est_valide' => false,
    ];

    protected ?string $exportClass = RevisionTacheExport::class;
    protected ?string $importClass = RevisionTacheImport::class;

    protected RevisionTacheService $revisionTacheService;
    protected RealisationTacheService $realisationTacheService;

    /**
     * Initialise les services nécessaires à l'entité RevisionTache et à ses sélecteurs relationnels.
     */
    public function __construct(
        RevisionTacheService $revisionTacheService,
        RealisationTacheService $realisationTacheService
    ) {
        parent::__construct();
        $this->service = $revisionTacheService;
        $this->revisionTacheService = $revisionTacheService;
        $this->realisationTacheService = $realisationTacheService;
    }

    /**
     * Crée un(e) revisionTache validé(e) par `RevisionTacheRequest` via `CrudController::handleStore()`.
     */
    public function store(RevisionTacheRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) revisionTache validé(e) par `RevisionTacheRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RevisionTacheRequest $request, string $id)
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
        ];
    }
}
