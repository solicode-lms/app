<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Requests\GappAppliedDirectiveRequest;
use Modules\PkgGapp\Services\CatalogueDirectiveService;
use Modules\PkgGapp\Services\GappAppliedDirectiveService;
use Modules\PkgGapp\Services\GappEntityService;

/**
 * Contrôleur de base généré par Gapp pour l'entité GappAppliedDirective.
 *
 * @gapp-version V3
 */
class BaseGappAppliedDirectiveController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'gappAppliedDirective';
    protected string $viewPrefix = 'PkgGapp::gappAppliedDirective';
    protected string $routePrefix = 'gappAppliedDirectives';
    protected string $bulkIdsKey = 'gappAppliedDirective_ids';
    protected string $formRequestClass = GappAppliedDirectiveRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::gappAppliedDirective.singular';
    protected string $pluralTranslationKey = 'PkgGapp::gappAppliedDirective.plural';

    protected array $filterableFields = ['scope', 'gapp_entity_id', 'catalogue_directive_id', 'is_implemented'];
    protected array $nullableFields = ['gapp_entity_id', 'target_key', 'value'];
    protected array $booleanFields = ['is_implemented'];
    protected array $defaultFormValues = [
        'scope' => 'entity',
        'gapp_entity_id' => '',
        'target_key' => '',
        'catalogue_directive_id' => '',
        'value' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected GappAppliedDirectiveService $gappAppliedDirectiveService;
    protected GappEntityService $gappEntityService;
    protected CatalogueDirectiveService $catalogueDirectiveService;

    /**
     * Initialise les services nécessaires à l'entité GappAppliedDirective et à ses sélecteurs relationnels.
     */
    public function __construct(
        GappAppliedDirectiveService $gappAppliedDirectiveService,
        GappEntityService $gappEntityService,
        CatalogueDirectiveService $catalogueDirectiveService
    ) {
        parent::__construct();
        $this->service = $gappAppliedDirectiveService;
        $this->gappAppliedDirectiveService = $gappAppliedDirectiveService;
        $this->gappEntityService = $gappEntityService;
        $this->catalogueDirectiveService = $catalogueDirectiveService;
    }

    /**
     * Crée un(e) gappAppliedDirective validé(e) par `GappAppliedDirectiveRequest` via `CrudController::handleStore()`.
     */
    public function store(GappAppliedDirectiveRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) gappAppliedDirective validé(e) par `GappAppliedDirectiveRequest` via `CrudController::handleUpdate()`.
     */
    public function update(GappAppliedDirectiveRequest $request, string $id)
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
            'gappEntities' => $this->gappEntityService->allForSelect(),
            'catalogueDirectives' => $this->catalogueDirectiveService->allForSelect(),
        ];
    }
}
