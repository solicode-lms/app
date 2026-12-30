<?php
// Gapp v3



namespace Modules\PkgNotification\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgNotification\App\Exports\DiscussionExport;
use Modules\PkgNotification\App\Imports\DiscussionImport;
use Modules\PkgNotification\App\Requests\DiscussionRequest;
use Modules\PkgNotification\Services\DiscussionService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Discussion.
 *
 * @gapp-version V3
 */
class BaseDiscussionController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'discussion';
    protected string $viewPrefix = 'PkgNotification::discussion';
    protected string $routePrefix = 'discussions';
    protected string $bulkIdsKey = 'discussion_ids';
    protected string $formRequestClass = DiscussionRequest::class;
    protected string $singularTranslationKey = 'PkgNotification::discussion.singular';
    protected string $pluralTranslationKey = 'PkgNotification::discussion.plural';

    protected array $filterableFields = ['aspect', 'statut', 'user_id', 'discussable_type'];
    protected array $nullableFields = ['context_type', 'context_id', 'reunion_demandee_at'];
    protected array $defaultFormValues = [
        'titre' => '',
        'aspect' => 'general',
        'statut' => 'ouverte',
        'user_id' => '',
        'discussable_type' => '',
        'discussable_id' => '',
        'context_type' => '',
        'context_id' => '',
        'reunion_demandee_at' => '',
    ];

    protected ?string $exportClass = DiscussionExport::class;
    protected ?string $importClass = DiscussionImport::class;

    protected DiscussionService $discussionService;
    protected UserService $userService;

    /**
     * Initialise les services nécessaires à l'entité Discussion et à ses sélecteurs relationnels.
     */
    public function __construct(
        DiscussionService $discussionService,
        UserService $userService
    ) {
        parent::__construct();
        $this->service = $discussionService;
        $this->discussionService = $discussionService;
        $this->userService = $userService;
    }

    /**
     * Crée un(e) discussion validé(e) par `DiscussionRequest` via `CrudController::handleStore()`.
     */
    public function store(DiscussionRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) discussion validé(e) par `DiscussionRequest` via `CrudController::handleUpdate()`.
     */
    public function update(DiscussionRequest $request, string $id)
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
            'users' => $this->userService->allForSelect(),
            'discussionMessagePermissions' => $this->buildEntityPermissions('discussionMessage'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->discussionService->getRelationsSummary($item);
    }
}
