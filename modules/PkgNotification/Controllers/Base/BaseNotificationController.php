<?php
// Gapp v3



namespace Modules\PkgNotification\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgNotification\App\Exports\NotificationExport;
use Modules\PkgNotification\App\Imports\NotificationImport;
use Modules\PkgNotification\App\Requests\NotificationRequest;
use Modules\PkgNotification\Services\NotificationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Notification.
 *
 * @gapp-version V3
 */
class BaseNotificationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'notification';
    protected string $viewPrefix = 'PkgNotification::notification';
    protected string $routePrefix = 'notifications';
    protected string $bulkIdsKey = 'notification_ids';
    protected string $formRequestClass = NotificationRequest::class;
    protected string $singularTranslationKey = 'PkgNotification::notification.singular';
    protected string $pluralTranslationKey = 'PkgNotification::notification.plural';

    protected array $filterableFields = ['is_read', 'user_id'];
    protected array $nullableFields = ['sent_at'];
    protected array $booleanFields = ['is_read'];
    protected array $defaultFormValues = [
        'title' => '',
        'message' => '',
        'sent_at' => '',
        'is_read' => false,
        'user_id' => '',
    ];

    protected ?string $exportClass = NotificationExport::class;
    protected ?string $importClass = NotificationImport::class;

    protected NotificationService $notificationService;
    protected UserService $userService;

    /**
     * Initialise les services nécessaires à l'entité Notification et à ses sélecteurs relationnels.
     */
    public function __construct(
        NotificationService $notificationService,
        UserService $userService
    ) {
        parent::__construct();
        $this->service = $notificationService;
        $this->notificationService = $notificationService;
        $this->userService = $userService;
    }

    /**
     * Crée un(e) notification validé(e) par `NotificationRequest` via `CrudController::handleStore()`.
     */
    public function store(NotificationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) notification validé(e) par `NotificationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(NotificationRequest $request, string $id)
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
        ];
    }
}
