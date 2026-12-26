<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Services\Base;

use Modules\Core\Models\SysColor;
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
    protected array $manyToOneMeta = ['workflowTache' => 'code', 'sysColor' => 'name', 'formateur' => 'nom'];
    protected string $labelAttribute = 'nom';
    protected array $readOnlyFields = ['formateur_id'];

    protected array $inlineEditableFields = [
        'ordre',
        'nom',
        'workflow_tache_id',
        'sys_color_id',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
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
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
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
            SysColor::class,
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
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(EtatRealisationTache $etatRealisationTache, int $limit = 10): array
    {
        $ancienPresenceTacheAbsencesCount = $etatRealisationTache->ancienPresenceTacheAbsences()->toBase()->count();
        $ancienPresenceTacheAbsencesPreview = $etatRealisationTache->ancienPresenceTacheAbsences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'presence_id', 'realisation_tache_id', 'ancien_etat_realisation_tache_id'])
            ->map(static fn ($presenceTacheAbsence) => [
                'id' => $presenceTacheAbsence->id,
                'reference' => $presenceTacheAbsence->reference,
            ])
            ->values()
            ->all();

        return [
            'ancienPresenceTacheAbsences_count' => $ancienPresenceTacheAbsencesCount,
            'ancienPresenceTacheAbsences_preview' => $ancienPresenceTacheAbsencesPreview,
        ];
    }
}
