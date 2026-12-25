<?php
// Gapp v3



namespace Modules\PkgTableauBord\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgTableauBord\Models\SuiviAccompagnement;

/**
 * Service de base généré par Gapp pour l'entité SuiviAccompagnement.
 *
 * @gapp-version V3
 */
class BaseSuiviAccompagnementService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour SuiviAccompagnement.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'realisation_tache_id',
        'type_remediation',
        'formateur_id',
        'est_traite',
        'diagnostic',
        'traite_le',
        'constat_accompagnement',
        'est_resolu',
        'reference',
    ];

    protected array $index_with_relations = ['realisationTache', 'formateur'];
    protected array $booleanFields = ['est_traite', 'est_resolu'];
    protected array $dateTimeFields = ['traite_le'];
    protected array $manyToOneMeta = ['realisationTache' => 'id', 'formateur' => 'nom'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'realisation_tache_id',
        'type_remediation',
        'formateur_id',
        'est_traite',
        'traite_le',
    ];

    protected array $inlineFieldTypes = [
        'realisation_tache_id' => 'select',
        'type_remediation' => 'string',
        'formateur_id' => 'select',
        'est_traite' => 'boolean',
        'traite_le' => 'date',
    ];

    /**
     * Constructeur de BaseSuiviAccompagnementService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new SuiviAccompagnement());
        $this->title = __('PkgTableauBord::suiviAccompagnement.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'realisation_tache_id' => ['formateur'],
            'type_remediation' => ['formateur'],
            'formateur_id' => ['formateur'],
            'est_traite' => ['formateur'],
            'diagnostic' => ['formateur'],
            'traite_le' => ['formateur'],
            'constat_accompagnement' => ['formateur'],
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

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgTableauBord::suiviAccompagnement.type_remediation')),
            'field' => 'type_remediation',
            'type' => 'String',
            'options' => [],
        ];

        if (!$this->shouldScopeByOwnership()) {
            $formateurService = new FormateurService();
            $formateurIds = $this->getAvailableFilterValues('formateur_id');
            $formateurs = $formateurService->getByIds($formateurIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgFormation::formateur.plural'),
                'formateur_id',
                Formateur::class,
                'nom',
                $formateurs
            );
        }

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgTableauBord::suiviAccompagnement.est_traite')),
            'field' => 'est_traite',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];
    }
}
