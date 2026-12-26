<?php
// Gapp v3



namespace Modules\PkgCompetences\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgCompetences\Models\CritereEvaluation;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCompetences\Services\UniteApprentissageService;

/**
 * Service de base généré par Gapp pour l'entité CritereEvaluation.
 *
 * @gapp-version V3
 */
class BaseCritereEvaluationService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour CritereEvaluation.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'reference',
        'intitule',
        'bareme',
        'phase_evaluation_id',
        'unite_apprentissage_id',
    ];

    protected array $index_with_relations = ['phaseEvaluation', 'uniteApprentissage'];
    protected array $manyToOneMeta = ['phaseEvaluation' => 'code', 'uniteApprentissage' => 'code'];
    protected string $labelAttribute = 'intitule';

    protected array $inlineEditableFields = [
        'ordre',
        'intitule',
        'phase_evaluation_id',
        'unite_apprentissage_id',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'intitule' => 'text',
        'phase_evaluation_id' => 'select',
        'unite_apprentissage_id' => 'select',
    ];

    /**
     * Constructeur de BaseCritereEvaluationService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new CritereEvaluation());
        $this->title = __('PkgCompetences::critereEvaluation.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $phaseEvaluationService = new PhaseEvaluationService();
        $phaseEvaluationIds = $this->getAvailableFilterValues('phase_evaluation_id');
        $phaseEvaluations = $phaseEvaluationService->getByIds($phaseEvaluationIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::phaseEvaluation.plural'),
            'phase_evaluation_id',
            PhaseEvaluation::class,
            'code',
            $phaseEvaluations
        );

        $uniteApprentissageService = new UniteApprentissageService();
        $uniteApprentissageIds = $this->getAvailableFilterValues('unite_apprentissage_id');
        $uniteApprentissages = $uniteApprentissageService->getByIds($uniteApprentissageIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::uniteApprentissage.plural'),
            'unite_apprentissage_id',
            UniteApprentissage::class,
            'code',
            $uniteApprentissages
        );
    }
}
