<?php
// Gapp v3



namespace Modules\PkgApprentissage\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgApprentissage\Models\RealisationUa;
use Modules\PkgApprentissage\Models\RealisationUaProjet;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service de base généré par Gapp pour l'entité RealisationUaProjet.
 *
 * @gapp-version V3
 */
class BaseRealisationUaProjetService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour RealisationUaProjet.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'realisation_tache_id',
        'realisation_ua_id',
        'note',
        'bareme',
        'remarque_formateur',
        'date_debut',
        'date_fin',
        'reference',
    ];

    protected array $index_with_relations = ['realisationTache', 'realisationUa'];
    protected array $dateTimeFields = ['date_debut', 'date_fin'];
    protected array $manyToOneMeta = ['realisationTache' => 'id', 'realisationUa' => 'id'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'realisation_tache_id',
        'realisation_ua_id',
        'note',
    ];

    protected array $inlineFieldTypes = [
        'realisation_tache_id' => 'select',
        'realisation_ua_id' => 'select',
        'note' => 'number',
    ];

    /**
     * Constructeur de BaseRealisationUaProjetService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new RealisationUaProjet());
        $this->title = __('PkgApprentissage::realisationUaProjet.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'realisation_tache_id' => [],
            'realisation_ua_id' => [],
            'note' => ['formateur', 'evaluateur', 'admin-formateur', 'responsable-formation', 'root'],
            'bareme' => [],
            'date_debut' => [],
            'date_fin' => [],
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

        $realisationUaService = new RealisationUaService();
        $realisationUaIds = $this->getAvailableFilterValues('realisation_ua_id');
        $realisationUas = $realisationUaService->getByIds($realisationUaIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprentissage::realisationUa.plural'),
            'realisation_ua_id',
            RealisationUa::class,
            'id',
            $realisationUas
        );
    }
}
