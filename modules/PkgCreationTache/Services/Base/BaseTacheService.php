<?php
// Gapp v3



namespace Modules\PkgCreationTache\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationProjet\Services\EquipeProjetService;
use Modules\PkgCreationTache\Models\Tache;

/**
 * Service de base généré par Gapp pour l'entité Tache.
 *
 * @gapp-version V3
 */
class BaseTacheService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Tache.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'priorite',
        'titre',
        'projet_id',
        'description',
        'dateDebut',
        'dateFin',
        'reference',
        'note',
        'equipe_projet_id',
        'phase_projet_id',
        'is_live_coding_task',
        'phase_evaluation_id',
        'chapitre_id',
        'seuil_live_coding',
        'mobilisation_ua_id',
        'projet_origine_note_id',
    ];

    protected array $index_with_relations = ['projet', 'equipeProjet.sysColor', 'phaseProjet', 'phaseEvaluation', 'chapitre', 'mobilisationUa', 'projetOrigineNote', 'livrables'];
    protected array $manyToManyFields = ['livrables'];
    protected array $booleanFields = ['is_live_coding_task'];
    protected array $dateTimeFields = ['dateDebut', 'dateFin'];
    protected array $manyToOneMeta = ['projet' => 'titre', 'equipeProjet' => 'nom', 'phaseProjet' => 'nom', 'phaseEvaluation' => 'code', 'chapitre' => 'code', 'mobilisationUa' => 'id', 'projetOrigineNote' => 'titre'];
    protected array $manyToManyMeta = ['livrables' => 'titre'];
    protected string $labelAttribute = 'titre';

    protected array $inlineEditableFields = [
        'ordre',
        'priorite',
        'titre',
        'note',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'priorite' => 'number',
        'titre' => 'string',
        'note' => 'number',
    ];

    /**
     * Constructeur de BaseTacheService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Tache());
        $this->title = __('PkgCreationTache::tache.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $equipeProjetService = new EquipeProjetService();
        $equipeProjetIds = $this->getAvailableFilterValues('equipe_projet_id');
        $equipeProjets = $equipeProjetService->getByIds($equipeProjetIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCreationProjet::equipeProjet.plural'),
            'equipe_projet_id',
            EquipeProjet::class,
            'nom',
            $equipeProjets
        );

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
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Tache $tache, int $limit = 10): array
    {
        $tacheAffectationsCount = $tache->tacheAffectations()->toBase()->count();
        $tacheAffectationsPreview = $tache->tacheAffectations()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'tache_id', 'affectation_projet_id', 'pourcentage_realisation_cache', 'seuil_live_coding', 'apprenant_live_coding_cache', 'reference', 'date_fin_live_coding_collectif'])
            ->map(static fn ($tacheAffectation) => [
                'id' => $tacheAffectation->id,
                'pourcentage_realisation_cache' => $tacheAffectation->pourcentage_realisation_cache,
                'seuil_live_coding' => $tacheAffectation->seuil_live_coding,
                'apprenant_live_coding_cache' => $tacheAffectation->apprenant_live_coding_cache,
                'reference' => $tacheAffectation->reference,
                'date_fin_live_coding_collectif' => $tacheAffectation->date_fin_live_coding_collectif
                    ? Carbon::parse($tacheAffectation->date_fin_live_coding_collectif)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'tacheAffectations_count' => $tacheAffectationsCount,
            'tacheAffectations_preview' => $tacheAffectationsPreview,
        ];
    }
}
