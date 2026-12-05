<?php
// Gapp v3

namespace Modules\PkgRealisationTache\Services\Base;

use Illuminate\Support\Facades\DB;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysColorService;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\WorkflowTacheService;

/**
 * Service de base généré par Gapp pour l'entité EtatRealisationTache.
 *
 * @gapp-version V3
 */
class BaseEtatRealisationTacheService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EtatRealisationTache.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'nom',
        'workflow_tache_id',
        'sys_color_id',
        'is_editable_only_by_formateur',
        'reference',
        'formateur_id',
        'description',
    ];

    protected array $index_with_relations = ['workflowTache.sysColor', 'sysColor', 'formateur'];
    protected array $booleanFields = ['is_editable_only_by_formateur'];
    protected array $manyToOneMeta = [
        'workflowTache' => 'code',
        'sysColor' => 'name',
        'formateur' => 'nom',
    ];
    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'ordre',
        'nom',
        'workflow_tache_id',
        'sys_color_id',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'string',
        'nom' => 'string',
        'workflow_tache_id' => 'select',
        'sys_color_id' => 'select',
    ];

    /**
     * Constructeur de BaseEtatRealisationTacheService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EtatRealisationTache());
        $this->title = __('PkgRealisationTache::etatRealisationTache.plural');
    }

    /**
     * Initialise les filtres relationnels dans le périmètre OwnedByUser courant.
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $workflowTacheService = new WorkflowTacheService();
        $workflowTacheIds = $this->getAvailableFilterValues('workflow_tache_id');
        $workflowTaches = $workflowTacheService->getByIds($workflowTacheIds);
        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationTache::workflowTache.plural'),
            'workflow_tache_id',
            WorkflowTache::class,
            'code',
            $workflowTaches
        );

        $sysColorService = new SysColorService();
        $sysColorIds = $this->getAvailableFilterValues('sys_color_id');
        $sysColors = $sysColorService->getByIds($sysColorIds);
        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::sysColor.plural'),
            'sys_color_id',
            \Modules\Core\Models\SysColor::class,
            'name',
            $sysColors
        );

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
    }

    /**
     * Retourne les statistiques de synthèse d'EtatRealisationTache dans le périmètre OwnedByUser.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getIndexStats(): array
    {
        $stats = parent::getIndexStats();

        $countsByWorkflow = $this->applyOwnershipScope($this->model->newQuery())
            ->withoutGlobalScope('ordre')
            ->reorder()
            ->select('workflow_tache_id', DB::raw('COUNT(*) as aggregate'))
            ->whereNotNull('workflow_tache_id')
            ->groupBy('workflow_tache_id')
            ->pluck('aggregate', 'workflow_tache_id');

        if ($countsByWorkflow->isEmpty()) {
            return $stats;
        }

        $workflows = WorkflowTache::query()
            ->whereIn('id', $countsByWorkflow->keys())
            ->orderBy('ordre')
            ->get(['id', 'code']);

        foreach ($workflows as $workflow) {
            $stats[] = [
                'icon' => 'fas fa-tasks',
                'label' => $workflow->code,
                'code' => 'workflow_' . $workflow->id,
                'value' => (int) ($countsByWorkflow[$workflow->id] ?? 0),
                'filterField' => 'workflow_tache_id',
                'filterValue' => (string) $workflow->id,
            ];
        }

        return $stats;
    }
}
