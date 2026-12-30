<?php
// Gapp v3



namespace Modules\PkgNotification\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgNotification\App\Exports\DiscussionMessageExport;
use Modules\PkgNotification\App\Imports\DiscussionMessageImport;
use Modules\PkgNotification\App\Requests\DiscussionMessageRequest;
use Modules\PkgNotification\Services\DiscussionMessageService;
use Modules\PkgNotification\Services\DiscussionService;

/**
 * Contrôleur de base généré par Gapp pour l'entité DiscussionMessage.
 *
 * @gapp-version V3
 */
class BaseDiscussionMessageController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'discussionMessage';
    protected string $viewPrefix = 'PkgNotification::discussionMessage';
    protected string $routePrefix = 'discussionMessages';
    protected string $bulkIdsKey = 'discussionMessage_ids';
    protected string $formRequestClass = DiscussionMessageRequest::class;
    protected string $singularTranslationKey = 'PkgNotification::discussionMessage.singular';
    protected string $pluralTranslationKey = 'PkgNotification::discussionMessage.plural';

    protected array $filterableFields = ['discussion_id', 'user_id'];
    protected array $defaultFormValues = [
        'discussion_id' => '',
        'user_id' => '',
        'contenu' => '',
    ];

    protected ?string $exportClass = DiscussionMessageExport::class;
    protected ?string $importClass = DiscussionMessageImport::class;

    protected DiscussionMessageService $discussionMessageService;
    protected DiscussionService $discussionService;
    protected UserService $userService;

    /**
     * Initialise les services nécessaires à l'entité DiscussionMessage et à ses sélecteurs relationnels.
     */
    public function __construct(
        DiscussionMessageService $discussionMessageService,
        DiscussionService $discussionService,
        UserService $userService
    ) {
        parent::__construct();
        $this->service = $discussionMessageService;
        $this->discussionMessageService = $discussionMessageService;
        $this->discussionService = $discussionService;
        $this->userService = $userService;
    }

    /**
     * Crée un(e) discussionMessage validé(e) par `DiscussionMessageRequest` via `CrudController::handleStore()`.
     */
    public function store(DiscussionMessageRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) discussionMessage validé(e) par `DiscussionMessageRequest` via `CrudController::handleUpdate()`.
     */
    public function update(DiscussionMessageRequest $request, string $id)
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
            'discussions' => $this->discussionService->allForSelect(),
            'users' => $this->userService->allForSelect(),
        ];
    }
}
