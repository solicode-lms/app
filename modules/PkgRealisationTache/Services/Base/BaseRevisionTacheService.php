<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\RevisionTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service de base généré par Gapp pour l'entité RevisionTache.
 *
 * @gapp-version V3
 */
class BaseRevisionTacheService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour RevisionTache.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'realisation_tache_id',
        'tentative',
        'date_demande',
        'message_formateur',
        'date_soumission',
        'date_validation',
        'est_valide',
    ];

    protected array $index_with_relations = ['realisationTache'];
    protected array $booleanFields = ['est_valide'];
    protected array $dateTimeFields = ['date_demande', 'date_soumission', 'date_validation'];
    protected array $manyToOneMeta = ['realisationTache' => 'id'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'realisation_tache_id',
        'date_validation',
    ];

    protected array $inlineFieldTypes = [
        'realisation_tache_id' => 'select',
        'date_validation' => 'date',
    ];

    /**
     * Constructeur de BaseRevisionTacheService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new RevisionTache());
        $this->title = __('PkgRealisationTache::revisionTache.plural');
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
