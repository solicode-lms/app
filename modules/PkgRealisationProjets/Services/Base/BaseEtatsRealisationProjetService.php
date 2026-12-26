<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;

/**
 * Service de base généré par Gapp pour l'entité EtatsRealisationProjet.
 *
 * @gapp-version V3
 */
class BaseEtatsRealisationProjetService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EtatsRealisationProjet.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'titre',
        'code',
        'description',
        'reference',
        'sys_color_id',
        'is_editable_by_formateur',
    ];

    protected array $index_with_relations = ['sysColor'];
    protected array $booleanFields = ['is_editable_by_formateur'];
    protected array $manyToOneMeta = ['sysColor' => 'name'];
    protected string $labelAttribute = 'code';

    protected array $inlineEditableFields = [
        'ordre',
        'titre',
        'description',
        'sys_color_id',
        'is_editable_by_formateur',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'titre' => 'string',
        'description' => 'text',
        'sys_color_id' => 'select',
        'is_editable_by_formateur' => 'boolean',
    ];

    /**
     * Constructeur de BaseEtatsRealisationProjetService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EtatsRealisationProjet());
        $this->title = __('PkgRealisationProjets::etatsRealisationProjet.plural');
    }
}
