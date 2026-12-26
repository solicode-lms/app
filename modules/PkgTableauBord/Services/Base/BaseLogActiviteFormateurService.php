<?php
// Gapp v3



namespace Modules\PkgTableauBord\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgTableauBord\Models\LogActiviteFormateur;

/**
 * Service de base généré par Gapp pour l'entité LogActiviteFormateur.
 *
 * @gapp-version V3
 */
class BaseLogActiviteFormateurService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour LogActiviteFormateur.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'formateur_id',
        'type_activite',
        'duree_secondes',
        'date_activite',
        'semaine_annee',
        'reference',
    ];

    protected array $index_with_relations = ['formateur'];
    protected array $dateTimeFields = ['date_activite'];
    protected array $manyToOneMeta = ['formateur' => 'nom'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'formateur_id',
    ];

    protected array $inlineFieldTypes = [
        'formateur_id' => 'select',
    ];

    /**
     * Constructeur de BaseLogActiviteFormateurService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new LogActiviteFormateur());
        $this->title = __('PkgTableauBord::logActiviteFormateur.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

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
