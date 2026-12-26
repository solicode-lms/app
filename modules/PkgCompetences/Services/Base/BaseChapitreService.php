<?php
// Gapp v3



namespace Modules\PkgCompetences\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;

/**
 * Service de base généré par Gapp pour l'entité Chapitre.
 *
 * @gapp-version V3
 */
class BaseChapitreService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Chapitre.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'code',
        'nom',
        'unite_apprentissage_id',
        'duree_en_heure',
        'isOfficiel',
        'lien',
        'description',
        'etape',
        'type_chapitre',
        'formateur_id',
        'reference',
        'is_imitation_ua',
    ];

    protected array $index_with_relations = ['uniteApprentissage', 'formateur'];
    protected array $booleanFields = ['isOfficiel', 'is_imitation_ua'];
    protected array $manyToOneMeta = ['uniteApprentissage' => 'code', 'formateur' => 'nom'];
    protected string $labelAttribute = 'code';

    protected array $inlineEditableFields = [
        'ordre',
        'code',
        'nom',
        'unite_apprentissage_id',
        'lien',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'code' => 'string',
        'nom' => 'string',
        'unite_apprentissage_id' => 'select',
        'lien' => 'string',
    ];

    /**
     * Constructeur de BaseChapitreService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Chapitre());
        $this->title = __('PkgCompetences::chapitre.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $microCompetenceService = new MicroCompetenceService();
        $microCompetenceIds = $this->getAvailableFilterValues('UniteApprentissage.Micro_competence_id');
        $microCompetences = $microCompetenceService->getByIds($microCompetenceIds);

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgCompetences::microCompetence.plural'),
            'UniteApprentissage.Micro_competence_id',
            MicroCompetence::class,
            'id',
            'id',
            $microCompetences
        );

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgCompetences::chapitre.isOfficiel')),
            'field' => 'isOfficiel',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];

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
}
