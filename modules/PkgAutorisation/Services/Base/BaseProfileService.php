<?php
// Gapp v3



namespace Modules\PkgAutorisation\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\Profile;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;

/**
 * Service de base généré par Gapp pour l'entité Profile.
 *
 * @gapp-version V3
 */
class BaseProfileService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Profile.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'user_id',
        'phone',
        'address',
        'profile_picture',
        'bio',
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
     * Constructeur de BaseProfileService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Profile());
        $this->title = __('PkgAutorisation::profile.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'user_id' => ['root'],
        ];
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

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
