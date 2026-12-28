<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Requests\GappMixinRequest;
use Modules\PkgGapp\Services\GappMixinService;

/**
 * Contrôleur de base généré par Gapp pour l'entité GappMixin.
 *
 * @gapp-version V3
 */
class BaseGappMixinController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'gappMixin';
    protected string $viewPrefix = 'PkgGapp::gappMixin';
    protected string $routePrefix = 'gappMixins';
    protected string $bulkIdsKey = 'gappMixin_ids';
    protected string $formRequestClass = GappMixinRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::gappMixin.singular';
    protected string $pluralTranslationKey = 'PkgGapp::gappMixin.plural';

    protected array $nullableFields = ['description'];
    protected array $defaultFormValues = [
        'slug' => '',
        'description' => '',
        'yaml_content' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected GappMixinService $gappMixinService;

    /**
     * Initialise les services nécessaires à l'entité GappMixin et à ses sélecteurs relationnels.
     */
    public function __construct(
        GappMixinService $gappMixinService
    ) {
        parent::__construct();
        $this->service = $gappMixinService;
        $this->gappMixinService = $gappMixinService;
    }

    /**
     * Crée un(e) gappMixin validé(e) par `GappMixinRequest` via `CrudController::handleStore()`.
     */
    public function store(GappMixinRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) gappMixin validé(e) par `GappMixinRequest` via `CrudController::handleUpdate()`.
     */
    public function update(GappMixinRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }
}
