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

        $realisationTachesCount = $tache->realisationTaches()->toBase()->count();
        $realisationTachesPreview = $tache->realisationTaches()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'tache_id', 'etat_realisation_tache_id', 'realisation_projet_id', 'dateDebut', 'dateFin', 'remarque_evaluateur', 'note', 'is_live_coding', 'cache_nombre_revisions', 'cache_date_entree_file', 'remarques_formateur', 'cache_date_debut_live_coding', 'remarques_apprenant', 'cache_delai_attente_minutes', 'cache_session_live_coding_id', 'tache_affectation_id', 'reference'])
            ->map(static fn ($realisationTache) => [
                'id' => $realisationTache->id,
                'remarque_evaluateur' => $realisationTache->remarque_evaluateur,
                'note' => $realisationTache->note,
                'cache_nombre_revisions' => $realisationTache->cache_nombre_revisions,
                'remarques_formateur' => $realisationTache->remarques_formateur,
                'remarques_apprenant' => $realisationTache->remarques_apprenant,
                'cache_delai_attente_minutes' => $realisationTache->cache_delai_attente_minutes,
                'cache_session_live_coding_id' => $realisationTache->cache_session_live_coding_id,
                'reference' => $realisationTache->reference,
                'is_live_coding' => (bool) $realisationTache->is_live_coding,
                'dateDebut' => $realisationTache->dateDebut
                    ? Carbon::parse($realisationTache->dateDebut)->format('Y-m-d H:i')
                    : null,
                'dateFin' => $realisationTache->dateFin
                    ? Carbon::parse($realisationTache->dateFin)->format('Y-m-d H:i')
                    : null,
                'cache_date_entree_file' => $realisationTache->cache_date_entree_file
                    ? Carbon::parse($realisationTache->cache_date_entree_file)->format('Y-m-d H:i')
                    : null,
                'cache_date_debut_live_coding' => $realisationTache->cache_date_debut_live_coding
                    ? Carbon::parse($realisationTache->cache_date_debut_live_coding)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'tacheAffectations_count' => $tacheAffectationsCount,
            'tacheAffectations_preview' => $tacheAffectationsPreview,
            'realisationTaches_count' => $realisationTachesCount,
            'realisationTaches_preview' => $realisationTachesPreview,
        ];
    }
}
