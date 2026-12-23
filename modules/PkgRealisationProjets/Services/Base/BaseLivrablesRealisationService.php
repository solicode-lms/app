<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgRealisationProjets\Models\LivrablesRealisation;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;

/**
 * Service de base généré par Gapp pour l'entité LivrablesRealisation.
 *
 * @gapp-version V3
 */
class BaseLivrablesRealisationService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour LivrablesRealisation.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'livrable_id',
        'lien',
        'titre',
        'description',
        'realisation_projet_id',
        'reference',
    ];

    protected array $index_with_relations = ['livrable', 'realisationProjet'];
    protected array $manyToOneMeta = ['livrable' => 'titre', 'realisationProjet' => 'id'];
    protected string $labelAttribute = 'titre';

    protected array $inlineEditableFields = [
        'livrable_id',
        'lien',
        'titre',
    ];

    protected array $inlineFieldTypes = [
        'livrable_id' => 'select',
        'lien' => 'string',
        'titre' => 'string',
    ];

    /**
     * Constructeur de BaseLivrablesRealisationService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new LivrablesRealisation());
        $this->title = __('PkgRealisationProjets::livrablesRealisation.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $livrableService = new LivrableService();
        $livrableIds = $this->getAvailableFilterValues('livrable_id');
        $livrables = $livrableService->getByIds($livrableIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCreationProjet::livrable.plural'),
            'livrable_id',
            Livrable::class,
            'titre',
            $livrables
        );

        if (!$this->shouldScopeByOwnership()) {
            $realisationProjetService = new RealisationProjetService();
            $realisationProjetIds = $this->getAvailableFilterValues('realisation_projet_id');
            $realisationProjets = $realisationProjetService->getByIds($realisationProjetIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgRealisationProjets::realisationProjet.plural'),
                'realisation_projet_id',
                RealisationProjet::class,
                'id',
                $realisationProjets
            );
        }
    }
}
