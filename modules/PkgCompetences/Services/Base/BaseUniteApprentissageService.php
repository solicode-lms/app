<?php
// Gapp v3



namespace Modules\PkgCompetences\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Services\FiliereService;

/**
 * Service de base généré par Gapp pour l'entité UniteApprentissage.
 *
 * @gapp-version V3
 */
class BaseUniteApprentissageService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour UniteApprentissage.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'code',
        'type_ua',
        'nom',
        'micro_competence_id',
        'lien',
        'description',
        'reference',
    ];

    protected array $index_with_relations = ['microCompetence'];
    protected array $manyToOneMeta = ['microCompetence' => 'titre'];
    protected string $labelAttribute = 'code';

    protected array $inlineEditableFields = [
        'ordre',
        'nom',
        'micro_competence_id',
        'lien',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'nom' => 'string',
        'micro_competence_id' => 'select',
        'lien' => 'string',
    ];

    /**
     * Constructeur de BaseUniteApprentissageService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new UniteApprentissage());
        $this->title = __('PkgCompetences::uniteApprentissage.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $filiereService = new FiliereService();
        $filiereIds = $this->getAvailableFilterValues('MicroCompetence.Competence.Module.filiere_id');
        $filieres = $filiereService->getByIds($filiereIds);

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgFormation::filiere.plural'),
            'MicroCompetence.Competence.Module.filiere_id',
            Filiere::class,
            'id',
            'id',
            $filieres,
            '[name=\'micro_competence_id\']',
            route('microCompetences.getData'),
            'competence.module.filiere_id'
        );

        $microCompetenceService = new MicroCompetenceService();
        $microCompetenceIds = $this->getAvailableFilterValues('micro_competence_id');
        $microCompetences = $microCompetenceService->getByIds($microCompetenceIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::microCompetence.plural'),
            'micro_competence_id',
            MicroCompetence::class,
            'titre',
            $microCompetences
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(UniteApprentissage $uniteApprentissage, int $limit = 10): array
    {
        $chapitresCount = $uniteApprentissage->chapitres()->toBase()->count();
        $chapitresPreview = $uniteApprentissage->chapitres()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'code', 'nom', 'unite_apprentissage_id', 'duree_en_heure', 'isOfficiel', 'lien', 'description', 'etape', 'type_chapitre', 'formateur_id', 'reference', 'is_imitation_ua'])
            ->map(static fn ($chapitre) => [
                'id' => $chapitre->id,
                'ordre' => $chapitre->ordre,
                'code' => $chapitre->code,
                'nom' => $chapitre->nom,
                'duree_en_heure' => $chapitre->duree_en_heure,
                'lien' => $chapitre->lien,
                'description' => $chapitre->description,
                'etape' => $chapitre->etape,
                'type_chapitre' => $chapitre->type_chapitre,
                'reference' => $chapitre->reference,
                'isOfficiel' => (bool) $chapitre->isOfficiel,
                'is_imitation_ua' => (bool) $chapitre->is_imitation_ua,
            ])
            ->values()
            ->all();

        $critereEvaluationsCount = $uniteApprentissage->critereEvaluations()->toBase()->count();
        $critereEvaluationsPreview = $uniteApprentissage->critereEvaluations()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'reference', 'intitule', 'bareme', 'phase_evaluation_id', 'unite_apprentissage_id'])
            ->map(static fn ($critereEvaluation) => [
                'id' => $critereEvaluation->id,
                'ordre' => $critereEvaluation->ordre,
                'reference' => $critereEvaluation->reference,
                'intitule' => $critereEvaluation->intitule,
                'bareme' => $critereEvaluation->bareme,
            ])
            ->values()
            ->all();

        $questionsCount = $uniteApprentissage->questions()->toBase()->count();
        $questionsPreview = $uniteApprentissage->questions()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'enonce', 'explication', 'type', 'is_actif', 'bareme', 'qcm_id', 'unite_apprentissage_id', 'reference'])
            ->map(static fn ($question) => [
                'id' => $question->id,
                'ordre' => $question->ordre,
                'enonce' => $question->enonce,
                'explication' => $question->explication,
                'type' => $question->type,
                'bareme' => $question->bareme,
                'reference' => $question->reference,
                'is_actif' => (bool) $question->is_actif,
            ])
            ->values()
            ->all();

        return [
            'chapitres_count' => $chapitresCount,
            'chapitres_preview' => $chapitresPreview,
            'critereEvaluations_count' => $critereEvaluationsCount,
            'critereEvaluations_preview' => $critereEvaluationsPreview,
            'questions_count' => $questionsCount,
            'questions_preview' => $questionsPreview,
        ];
    }
}
