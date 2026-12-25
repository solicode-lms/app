<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service de base généré par Gapp pour l'entité HistoriqueRealisationTache.
 *
 * @gapp-version V3
 */
class BaseHistoriqueRealisationTacheService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour HistoriqueRealisationTache.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'changement',
        'dateModification',
        'realisation_tache_id',
        'user_id',
        'reference',
        'isFeedback',
    ];

    protected array $index_with_relations = ['realisationTache', 'user'];
    protected array $booleanFields = ['isFeedback'];
    protected array $dateTimeFields = ['dateModification'];
    protected array $manyToOneMeta = ['realisationTache' => 'id', 'user' => 'name'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'changement',
        'dateModification',
        'user_id',
    ];

    protected array $inlineFieldTypes = [
        'changement' => 'text',
        'dateModification' => 'date',
        'user_id' => 'select',
    ];

    /**
     * Constructeur de BaseHistoriqueRealisationTacheService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new HistoriqueRealisationTache());
        $this->title = __('PkgRealisationTache::historiqueRealisationTache.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'dateModification' => ['admin'],
            'user_id' => ['admin'],
            'isFeedback' => ['admin'],
        ];
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $realisationTacheService = new RealisationTacheService();
        $realisationTacheIds = $this->getAvailableFilterValues('realisation_tache_id');
        $realisationTaches = $realisationTacheService->getByIds($realisationTacheIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationTache::realisationTache.plural'),
            'realisation_tache_id',
            RealisationTache::class,
            'id',
            $realisationTaches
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
