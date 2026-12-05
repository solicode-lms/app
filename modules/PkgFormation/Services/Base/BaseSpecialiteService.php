<?php
// Gapp v3



namespace Modules\PkgFormation\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\Specialite;
use Modules\PkgFormation\Services\FormateurService;

/**
 * Service de base généré par Gapp pour l'entité Specialite.
 *
 * @gapp-version V3
 */
class BaseSpecialiteService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Specialite.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'nom',
        'description',
        'reference',
    ];

    protected array $index_with_relations = ['formateurs'];
    protected array $manyToManyFields = ['formateurs'];
    protected array $manyToManyMeta = ['formateurs' => 'nom'];
    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'nom',
    ];

    protected array $inlineFieldTypes = [
        'nom' => 'string',
    ];

    /**
     * Constructeur de BaseSpecialiteService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Specialite());
        $this->title = __('PkgFormation::specialite.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $formateurService = new FormateurService();
        $formateurIds = $this->getAvailableFilterValues('formateurs.id');
        $formateurs = $formateurService->getByIds($formateurIds);

        $this->fieldsFilterable[] = $this->generateManyToManyFilter(
            __('PkgFormation::formateur.plural'),
            'formateur_id',
            Formateur::class,
            'nom',
            $formateurs
        );
    }
}
