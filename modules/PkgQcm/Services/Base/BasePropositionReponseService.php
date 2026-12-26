<?php
// Gapp v3



namespace Modules\PkgQcm\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgQcm\Models\PropositionReponse;
use Modules\PkgQcm\Models\Question;
use Modules\PkgQcm\Services\QuestionService;

/**
 * Service de base généré par Gapp pour l'entité PropositionReponse.
 *
 * @gapp-version V3
 */
class BasePropositionReponseService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour PropositionReponse.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'reference',
        'libelle',
        'is_correcte',
        'question_id',
    ];

    protected array $index_with_relations = ['question', 'reponseQcms'];
    protected array $manyToManyFields = ['reponseQcms'];
    protected array $booleanFields = ['is_correcte'];
    protected array $manyToOneMeta = ['question' => 'type'];
    protected array $manyToManyMeta = ['reponseQcms' => 'id'];
    protected string $labelAttribute = 'libelle';

    protected array $inlineEditableFields = [
        'libelle',
        'is_correcte',
    ];

    protected array $inlineFieldTypes = [
        'libelle' => 'text',
        'is_correcte' => 'boolean',
    ];

    /**
     * Constructeur de BasePropositionReponseService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new PropositionReponse());
        $this->title = __('PkgQcm::propositionReponse.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        if (!$this->shouldScopeByOwnership()) {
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
}
