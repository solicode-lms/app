<?php
// Gapp v3



namespace Modules\PkgNotification\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgNotification\Models\Notification;

/**
 * Service de base généré par Gapp pour l'entité Notification.
 *
 * @gapp-version V3
 */
class BaseNotificationService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Notification.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'title',
        'type',
        'message',
        'sent_at',
        'is_read',
        'user_id',
        'data',
    ];

    protected array $index_with_relations = ['user'];
    protected array $booleanFields = ['is_read'];
    protected array $dateTimeFields = ['sent_at'];
    protected array $manyToOneMeta = ['user' => 'name'];
    protected string $labelAttribute = 'title';

    protected array $inlineEditableFields = [
        'title',
        'message',
        'sent_at',
    ];

    protected array $inlineFieldTypes = [
        'title' => 'string',
        'message' => 'text',
        'sent_at' => 'date',
    ];

    /**
     * Constructeur de BaseNotificationService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Notification());
        $this->title = __('PkgNotification::notification.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgNotification::notification.is_read')),
            'field' => 'is_read',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];

        if (!$this->shouldScopeByOwnership()) {
            $userService = new UserService();
            $userIds = $this->getAvailableFilterValues('user_id');
            $users = $userService->getByIds($userIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgAutorisation::user.plural'),
                'user_id',
                User::class,
                'name',
                $users
            );
        }
    }
}
