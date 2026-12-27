<?php
// Gapp v3



namespace Modules\PkgBlog\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgBlog\App\Requests\TagRequest;
use Modules\PkgBlog\Services\TagService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Tag.
 *
 * @gapp-version V3
 */
class BaseTagController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'tag';
    protected string $viewPrefix = 'PkgBlog::tag';
    protected string $routePrefix = 'tags';
    protected string $bulkIdsKey = 'tag_ids';
    protected string $formRequestClass = TagRequest::class;
    protected string $singularTranslationKey = 'PkgBlog::tag.singular';
    protected string $pluralTranslationKey = 'PkgBlog::tag.plural';

    protected array $nullableFields = ['description'];
    protected array $defaultFormValues = [
        'nom' => '',
        'description' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected TagService $tagService;

    /**
     * Initialise les services nécessaires à l'entité Tag et à ses sélecteurs relationnels.
     */
    public function __construct(
        TagService $tagService
    ) {
        parent::__construct();
        $this->service = $tagService;
        $this->tagService = $tagService;
    }

    /**
     * Crée un(e) tag validé(e) par `TagRequest` via `CrudController::handleStore()`.
     */
    public function store(TagRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) tag validé(e) par `TagRequest` via `CrudController::handleUpdate()`.
     */
    public function update(TagRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }
}
