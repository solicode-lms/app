<?php
// Gapp v3



namespace Modules\PkgCompetences\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgCompetences\Models\PhaseEvaluation;

/**
 * Service de base généré par Gapp pour l'entité PhaseEvaluation.
 *
 * @gapp-version V3
 */
class BasePhaseEvaluationService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour PhaseEvaluation.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'reference',
        'code',
        'libelle',
        'coefficient',
        'description',
    ];

    protected string $labelAttribute = 'code';

    protected array $inlineEditableFields = [
        'ordre',
        'code',
        'libelle',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'code' => 'string',
        'libelle' => 'string',
    ];

    /**
     * Constructeur de BasePhaseEvaluationService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new PhaseEvaluation());
        $this->title = __('PkgCompetences::phaseEvaluation.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(PhaseEvaluation $phaseEvaluation, int $limit = 10): array
    {
        $critereEvaluationsCount = $phaseEvaluation->critereEvaluations()->toBase()->count();
        $critereEvaluationsPreview = $phaseEvaluation->critereEvaluations()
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

        $tachesCount = $phaseEvaluation->taches()->toBase()->count();
        $tachesPreview = $phaseEvaluation->taches()
            ->with(['livrables:id,titre'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'priorite', 'titre', 'projet_id', 'description', 'dateDebut', 'dateFin', 'reference', 'note', 'equipe_projet_id', 'phase_projet_id', 'is_live_coding_task', 'phase_evaluation_id', 'chapitre_id', 'seuil_live_coding', 'mobilisation_ua_id', 'projet_origine_note_id'])
            ->map(static fn ($tache) => [
                'id' => $tache->id,
                'ordre' => $tache->ordre,
                'priorite' => $tache->priorite,
                'titre' => $tache->titre,
                'description' => $tache->description,
                'reference' => $tache->reference,
                'note' => $tache->note,
                'seuil_live_coding' => $tache->seuil_live_coding,
                'is_live_coding_task' => (bool) $tache->is_live_coding_task,
                'dateDebut' => $tache->dateDebut
                    ? Carbon::parse($tache->dateDebut)->format('Y-m-d H:i')
                    : null,
                'dateFin' => $tache->dateFin
                    ? Carbon::parse($tache->dateFin)->format('Y-m-d H:i')
                    : null,
                'livrables' => $tache->livrables->pluck('titre')->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'critereEvaluations_count' => $critereEvaluationsCount,
            'critereEvaluations_preview' => $critereEvaluationsPreview,
            'taches_count' => $tachesCount,
            'taches_preview' => $tachesPreview,
        ];
    }
}
