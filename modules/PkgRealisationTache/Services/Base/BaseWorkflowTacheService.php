<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Services\Base;

use Modules\Core\Models\SysColor;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysColorService;
use Modules\PkgRealisationTache\Models\WorkflowTache;

/**
 * Service de base généré par Gapp pour l'entité WorkflowTache.
 *
 * @gapp-version V3
 */
class BaseWorkflowTacheService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour WorkflowTache.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'code',
        'titre',
        'description',
        'is_editable_only_by_formateur',
        'reference',
        'sys_color_id',
    ];

    protected array $index_with_relations = ['sysColor'];
    protected array $booleanFields = ['is_editable_only_by_formateur'];
    protected array $manyToOneMeta = ['sysColor' => 'name'];
    protected string $labelAttribute = 'code';

    protected array $inlineEditableFields = [
        'ordre',
        'code',
        'titre',
        'sys_color_id',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'code' => 'string',
        'titre' => 'string',
        'sys_color_id' => 'select',
    ];

    /**
     * Constructeur de BaseWorkflowTacheService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new WorkflowTache());
        $this->title = __('PkgRealisationTache::workflowTache.plural');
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

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(WorkflowTache $workflowTache, int $limit = 10): array
    {
        $etatRealisationTachesCount = $workflowTache->etatRealisationTaches()->toBase()->count();
        $etatRealisationTachesPreview = $workflowTache->etatRealisationTaches()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'nom', 'workflow_tache_id', 'sys_color_id', 'is_editable_only_by_formateur', 'reference', 'formateur_id', 'description'])
            ->map(static fn ($etatRealisationTache) => [
                'id' => $etatRealisationTache->id,
                'ordre' => $etatRealisationTache->ordre,
                'nom' => $etatRealisationTache->nom,
                'reference' => $etatRealisationTache->reference,
                'description' => $etatRealisationTache->description,
                'is_editable_only_by_formateur' => (bool) $etatRealisationTache->is_editable_only_by_formateur,
            ])
            ->values()
            ->all();

        return [
            'etatRealisationTaches_count' => $etatRealisationTachesCount,
            'etatRealisationTaches_preview' => $etatRealisationTachesPreview,
        ];
    }
}
