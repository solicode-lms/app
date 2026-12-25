<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgRealisationTache\Models\LiveCoding;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service de base généré par Gapp pour l'entité LiveCoding.
 *
 * @gapp-version V3
 */
class BaseLiveCodingService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour LiveCoding.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'realisation_tache_id',
        'tentative',
        'est_valide',
        'date_passage',
        'commentaire',
    ];

    protected array $index_with_relations = ['realisationTache'];
    protected array $booleanFields = ['est_valide'];
    protected array $dateTimeFields = ['date_passage'];
    protected array $manyToOneMeta = ['realisationTache' => 'id'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'realisation_tache_id',
        'commentaire',
    ];

    protected array $inlineFieldTypes = [
        'realisation_tache_id' => 'select',
        'commentaire' => 'text',
    ];

    /**
     * Constructeur de BaseLiveCodingService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new LiveCoding());
        $this->title = __('PkgRealisationTache::liveCoding.plural');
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
    }
}
