<?php
// Gapp v3



namespace Modules\PkgNotification\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgNotification\Models\Discussion;

/**
 * Service de base généré par Gapp pour l'entité Discussion.
 *
 * @gapp-version V3
 */
class BaseDiscussionService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Discussion.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'titre',
        'aspect',
        'statut',
        'user_id',
        'discussable_type',
        'discussable_id',
        'context_type',
        'context_id',
        'reunion_demandee_at',
        'reference',
    ];

    protected array $index_with_relations = ['user'];
    protected array $dateTimeFields = ['reunion_demandee_at'];
    protected array $manyToOneMeta = ['user' => 'name'];
    protected string $labelAttribute = 'titre';

    protected array $inlineEditableFields = [
        'titre',
        'aspect',
        'statut',
        'user_id',
        'discussable_type',
        'reunion_demandee_at',
    ];

    protected array $inlineFieldTypes = [
        'titre' => 'string',
        'aspect' => 'string',
        'statut' => 'string',
        'user_id' => 'select',
        'discussable_type' => 'string',
        'reunion_demandee_at' => 'date',
    ];

    /**
     * Constructeur de BaseDiscussionService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Discussion());
        $this->title = __('PkgNotification::discussion.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgNotification::discussion.aspect')),
            'field' => 'aspect',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgNotification::discussion.statut')),
            'field' => 'statut',
            'type' => 'String',
            'options' => [],
        ];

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

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgNotification::discussion.discussable_type')),
            'field' => 'discussable_type',
            'type' => 'String',
            'options' => [],
        ];
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Discussion $discussion, int $limit = 10): array
    {
        $discussionMessagesCount = $discussion->discussionMessages()->toBase()->count();
        $discussionMessagesPreview = $discussion->discussionMessages()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'discussion_id', 'user_id', 'contenu', 'reference'])
            ->map(static fn ($discussionMessage) => [
                'id' => $discussionMessage->id,
                'contenu' => $discussionMessage->contenu,
                'reference' => $discussionMessage->reference,
            ])
            ->values()
            ->all();

        return [
            'discussionMessages_count' => $discussionMessagesCount,
            'discussionMessages_preview' => $discussionMessagesPreview,
        ];
    }
}
