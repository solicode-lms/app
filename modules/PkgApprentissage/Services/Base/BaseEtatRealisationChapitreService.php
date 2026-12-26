<?php
// Gapp v3



namespace Modules\PkgApprentissage\Services\Base;

use Modules\Core\Models\SysColor;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;

/**
 * Service de base généré par Gapp pour l'entité EtatRealisationChapitre.
 *
 * @gapp-version V3
 */
class BaseEtatRealisationChapitreService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EtatRealisationChapitre.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'nom',
        'code',
        'sys_color_id',
        'is_editable_only_by_formateur',
        'description',
        'reference',
    ];

    protected array $index_with_relations = ['sysColor'];
    protected array $booleanFields = ['is_editable_only_by_formateur'];
    protected array $manyToOneMeta = ['sysColor' => 'name'];
    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'ordre',
        'nom',
        'code',
        'sys_color_id',
        'is_editable_only_by_formateur',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'nom' => 'string',
        'code' => 'string',
        'sys_color_id' => 'select',
        'is_editable_only_by_formateur' => 'boolean',
    ];

    /**
     * Constructeur de BaseEtatRealisationChapitreService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EtatRealisationChapitre());
        $this->title = __('PkgApprentissage::etatRealisationChapitre.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $sysColorService = new SysColorService();
        $sysColorIds = $this->getAvailableFilterValues('sys_color_id');
        $sysColors = $sysColorService->getByIds($sysColorIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::sysColor.plural'),
            'sys_color_id',
            SysColor::class,
            'name',
            $sysColors
        );
    }
}
