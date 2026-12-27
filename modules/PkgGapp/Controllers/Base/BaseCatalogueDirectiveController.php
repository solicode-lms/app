<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Requests\CatalogueDirectiveRequest;
use Modules\PkgGapp\Services\CatalogueDirectiveService;

/**
 * Contrôleur de base généré par Gapp pour l'entité CatalogueDirective.
 *
 * @gapp-version V3
 */
class BaseCatalogueDirectiveController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'catalogueDirective';
    protected string $viewPrefix = 'PkgGapp::catalogueDirective';
    protected string $routePrefix = 'catalogueDirectives';
    protected string $bulkIdsKey = 'catalogueDirective_ids';
    protected string $formRequestClass = CatalogueDirectiveRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::catalogueDirective.singular';
    protected string $pluralTranslationKey = 'PkgGapp::catalogueDirective.plural';

    protected array $filterableFields = ['scope', 'category', 'type', 'is_implemented'];
    protected array $nullableFields = ['description', 'default_value', 'example_value'];
    protected array $booleanFields = ['is_implemented'];
    protected array $defaultFormValues = [
        'slug' => '',
        'scope' => '',
        'category' => '',
        'title_fr' => '',
        'type' => '',
        'is_implemented' => false,
        'description' => '',
        'default_value' => '',
        'example_value' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected CatalogueDirectiveService $catalogueDirectiveService;

    /**
     * Initialise les services nécessaires à l'entité CatalogueDirective et à ses sélecteurs relationnels.
     */
    public function __construct(
        CatalogueDirectiveService $catalogueDirectiveService
    ) {
        parent::__construct();
        $this->service = $catalogueDirectiveService;
        $this->catalogueDirectiveService = $catalogueDirectiveService;
    }

    /**
     * Crée un(e) catalogueDirective validé(e) par `CatalogueDirectiveRequest` via `CrudController::handleStore()`.
     */
    public function store(CatalogueDirectiveRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) catalogueDirective validé(e) par `CatalogueDirectiveRequest` via `CrudController::handleUpdate()`.
     */
    public function update(CatalogueDirectiveRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }
}
