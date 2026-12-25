<?php
// Gapp v3



namespace Modules\Core\Services\Base;

use Modules\Core\Models\UserModelFilter;
use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;

/**
 * Service de base généré par Gapp pour l'entité UserModelFilter.
 *
 * @gapp-version V3
 */
class BaseUserModelFilterService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour UserModelFilter.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'user_id',
        'model_name',
        'context_key',
        'filters',
    ];

    protected array $index_with_relations = ['user'];
    protected array $manyToOneMeta = ['user' => 'name'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'user_id',
    ];

    protected array $inlineFieldTypes = [
        'user_id' => 'select',
    ];

    /**
     * Constructeur de BaseUserModelFilterService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new UserModelFilter());
        $this->title = __('Core::userModelFilter.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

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
