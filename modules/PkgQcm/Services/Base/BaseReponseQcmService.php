<?php
// Gapp v3



namespace Modules\PkgQcm\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgQcm\Models\Question;
use Modules\PkgQcm\Models\RealisationQcm;
use Modules\PkgQcm\Models\ReponseQcm;
use Modules\PkgQcm\Services\QuestionService;
use Modules\PkgQcm\Services\RealisationQcmService;

/**
 * Service de base généré par Gapp pour l'entité ReponseQcm.
 *
 * @gapp-version V3
 */
class BaseReponseQcmService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour ReponseQcm.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'realisation_qcm_id',
        'question_id',
        'date_reponse',
    ];

    protected array $index_with_relations = ['realisationQcm', 'question', 'propositionReponses', 'realisationUaPrototypes'];
    protected array $manyToManyFields = ['propositionReponses', 'realisationUaPrototypes'];
    protected array $dateTimeFields = ['date_reponse'];
    protected array $manyToOneMeta = ['realisationQcm' => 'id', 'question' => 'type'];
    protected array $manyToManyMeta = ['propositionReponses' => 'libelle', 'realisationUaPrototypes' => 'id'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'realisation_qcm_id',
        'question_id',
    ];

    protected array $inlineFieldTypes = [
        'realisation_qcm_id' => 'select',
        'question_id' => 'select',
    ];

    /**
     * Constructeur de BaseReponseQcmService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new ReponseQcm());
        $this->title = __('PkgQcm::reponseQcm.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        if (!$this->shouldScopeByOwnership()) {
            $realisationQcmService = new RealisationQcmService();
            $realisationQcmIds = $this->getAvailableFilterValues('realisation_qcm_id');
            $realisationQcms = $realisationQcmService->getByIds($realisationQcmIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgQcm::realisationQcm.plural'),
                'realisation_qcm_id',
                RealisationQcm::class,
                'id',
                $realisationQcms
            );
        }

        $questionService = new QuestionService();
        $questionIds = $this->getAvailableFilterValues('question_id');
        $questions = $questionService->getByIds($questionIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgQcm::question.plural'),
            'question_id',
            Question::class,
            'type',
            $questions
        );
    }
}
