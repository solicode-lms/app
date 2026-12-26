<?php
// Gapp v3



namespace Modules\PkgEvaluateurs\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Models\SysColor;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysColorService;
use Modules\PkgEvaluateurs\Models\EtatEvaluationProjet;

/**
 * Service de base généré par Gapp pour l'entité EtatEvaluationProjet.
 *
 * @gapp-version V3
 */
class BaseEtatEvaluationProjetService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EtatEvaluationProjet.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'code',
        'titre',
        'description',
        'reference',
        'sys_color_id',
    ];

    protected array $index_with_relations = ['sysColor'];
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
     * Constructeur de BaseEtatEvaluationProjetService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EtatEvaluationProjet());
        $this->title = __('PkgEvaluateurs::etatEvaluationProjet.plural');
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
    public function getRelationsSummary(EtatEvaluationProjet $etatEvaluationProjet, int $limit = 10): array
    {
        $evaluationRealisationProjetsCount = $etatEvaluationProjet->evaluationRealisationProjets()->toBase()->count();
        $evaluationRealisationProjetsPreview = $etatEvaluationProjet->evaluationRealisationProjets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'realisation_projet_id', 'evaluateur_id', 'date_evaluation', 'etat_evaluation_projet_id', 'remarques', 'reference'])
            ->map(static fn ($evaluationRealisationProjet) => [
                'id' => $evaluationRealisationProjet->id,
                'remarques' => $evaluationRealisationProjet->remarques,
                'reference' => $evaluationRealisationProjet->reference,
                'date_evaluation' => $evaluationRealisationProjet->date_evaluation
                    ? Carbon::parse($evaluationRealisationProjet->date_evaluation)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'evaluationRealisationProjets_count' => $evaluationRealisationProjetsCount,
            'evaluationRealisationProjets_preview' => $evaluationRealisationProjetsPreview,
        ];
    }
}
