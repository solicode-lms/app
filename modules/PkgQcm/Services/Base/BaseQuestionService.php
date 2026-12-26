<?php
// Gapp v3



namespace Modules\PkgQcm\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgQcm\Models\Qcm;
use Modules\PkgQcm\Models\Question;
use Modules\PkgQcm\Services\QcmService;

/**
 * Service de base généré par Gapp pour l'entité Question.
 *
 * @gapp-version V3
 */
class BaseQuestionService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Question.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'enonce',
        'explication',
        'type',
        'is_actif',
        'bareme',
        'qcm_id',
        'unite_apprentissage_id',
        'reference',
    ];

    protected array $index_with_relations = ['qcm', 'uniteApprentissage'];
    protected array $booleanFields = ['is_actif'];
    protected array $manyToOneMeta = ['qcm' => 'titre', 'uniteApprentissage' => 'code'];
    protected string $labelAttribute = 'type';

    protected array $inlineEditableFields = [
        'enonce',
        'type',
        'unite_apprentissage_id',
    ];

    protected array $inlineFieldTypes = [
        'enonce' => 'text',
        'type' => 'string',
        'unite_apprentissage_id' => 'select',
    ];

    /**
     * Constructeur de BaseQuestionService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Question());
        $this->title = __('PkgQcm::question.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        if (!$this->shouldScopeByOwnership()) {
            $qcmService = new QcmService();
            $qcmIds = $this->getAvailableFilterValues('qcm_id');
            $qcms = $qcmService->getByIds($qcmIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgQcm::qcm.plural'),
                'qcm_id',
                Qcm::class,
                'titre',
                $qcms
            );
        }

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

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Question $question, int $limit = 10): array
    {
        $propositionReponsesCount = $question->propositionReponses()->toBase()->count();
        $propositionReponsesPreview = $question->propositionReponses()
            ->with(['reponseQcms:id,id'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'reference', 'libelle', 'is_correcte', 'question_id'])
            ->map(static fn ($propositionReponse) => [
                'id' => $propositionReponse->id,
                'ordre' => $propositionReponse->ordre,
                'reference' => $propositionReponse->reference,
                'libelle' => $propositionReponse->libelle,
                'is_correcte' => (bool) $propositionReponse->is_correcte,
                'reponseQcms' => $propositionReponse->reponseQcms->pluck('id')->values()->all(),
            ])
            ->values()
            ->all();

        $reponseQcmsCount = $question->reponseQcms()->toBase()->count();
        $reponseQcmsPreview = $question->reponseQcms()
            ->with(['propositionReponses:id,libelle', 'realisationUaPrototypes:id,id'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'realisation_qcm_id', 'question_id', 'date_reponse'])
            ->map(static fn ($reponseQcm) => [
                'id' => $reponseQcm->id,
                'reference' => $reponseQcm->reference,
                'date_reponse' => $reponseQcm->date_reponse
                    ? Carbon::parse($reponseQcm->date_reponse)->format('Y-m-d H:i')
                    : null,
                'propositionReponses' => $reponseQcm->propositionReponses->pluck('libelle')->values()->all(),
                'realisationUaPrototypes' => $reponseQcm->realisationUaPrototypes->pluck('id')->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'propositionReponses_count' => $propositionReponsesCount,
            'propositionReponses_preview' => $propositionReponsesPreview,
            'reponseQcms_count' => $reponseQcmsCount,
            'reponseQcms_preview' => $reponseQcmsPreview,
        ];
    }
}
