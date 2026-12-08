<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Models\Resource;
use Modules\PkgCreationProjet\Services\ProjetService;

/**
 * Service de base généré par Gapp pour l'entité Resource.
 *
 * @gapp-version V3
 */
class BaseResourceService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Resource.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'nom',
        'lien',
        'description',
        'projet_id',
        'reference',
    ];

    protected array $index_with_relations = ['projet'];
    protected array $manyToOneMeta = ['projet' => 'titre'];
    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'nom',
        'lien',
    ];

    protected array $inlineFieldTypes = [
        'nom' => 'string',
        'lien' => 'string',
    ];

    /**
     * Constructeur de BaseResourceService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Resource());
        $this->title = __('PkgCreationProjet::resource.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        if (!$this->shouldScopeByOwnership()) {
            $projetService = new ProjetService();
            $projetIds = $this->getAvailableFilterValues('projet_id');
            $projets = $projetService->getByIds($projetIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgCreationProjet::projet.plural'),
                'projet_id',
                Projet::class,
                'titre',
                $projets
            );
        }
    }
}
