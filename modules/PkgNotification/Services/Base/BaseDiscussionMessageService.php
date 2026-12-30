<?php
// Gapp v3



namespace Modules\PkgNotification\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgNotification\Models\Discussion;
use Modules\PkgNotification\Models\DiscussionMessage;
use Modules\PkgNotification\Services\DiscussionService;

/**
 * Service de base généré par Gapp pour l'entité DiscussionMessage.
 *
 * @gapp-version V3
 */
class BaseDiscussionMessageService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour DiscussionMessage.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'discussion_id',
        'user_id',
        'contenu',
        'reference',
    ];

    protected array $index_with_relations = ['discussion', 'user'];
    protected array $manyToOneMeta = ['discussion' => 'titre', 'user' => 'name'];
    protected string $labelAttribute = 'reference';

    protected array $inlineEditableFields = [
        'discussion_id',
        'user_id',
        'contenu',
    ];

    protected array $inlineFieldTypes = [
        'discussion_id' => 'select',
        'user_id' => 'select',
        'contenu' => 'text',
    ];

    /**
     * Constructeur de BaseDiscussionMessageService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new DiscussionMessage());
        $this->title = __('PkgNotification::discussionMessage.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $discussionService = new DiscussionService();
        $discussionIds = $this->getAvailableFilterValues('discussion_id');
        $discussions = $discussionService->getByIds($discussionIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgNotification::discussion.plural'),
            'discussion_id',
            Discussion::class,
            'titre',
            $discussions
        );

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
