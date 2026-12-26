<?php
// Gapp v3



namespace Modules\PkgApprenants\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Models\SousGroupe;
use Modules\PkgApprenants\Services\GroupeService;

/**
 * Service de base généré par Gapp pour l'entité SousGroupe.
 *
 * @gapp-version V3
 */
class BaseSousGroupeService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour SousGroupe.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'nom',
        'description',
        'groupe_id',
    ];

    protected array $index_with_relations = ['groupe', 'apprenants'];
    protected array $manyToManyFields = ['apprenants'];
    protected array $manyToOneMeta = ['groupe' => 'code'];
    protected array $manyToManyMeta = ['apprenants' => 'nom'];
    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'nom',
        'groupe_id',
    ];

    protected array $inlineFieldTypes = [
        'nom' => 'string',
        'groupe_id' => 'select',
    ];

    /**
     * Constructeur de BaseSousGroupeService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new SousGroupe());
        $this->title = __('PkgApprenants::sousGroupe.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $groupeService = new GroupeService();
        $groupeIds = $this->getAvailableFilterValues('groupe_id');
        $groupes = $groupeService->getByIds($groupeIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprenants::groupe.plural'),
            'groupe_id',
            Groupe::class,
            'code',
            $groupes
        );
    }
}
