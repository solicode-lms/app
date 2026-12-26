<?php
// Gapp v3



namespace Modules\PkgCreationTache\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgCreationTache\Models\PhaseProjet;

/**
 * Service de base généré par Gapp pour l'entité PhaseProjet.
 *
 * @gapp-version V3
 */
class BasePhaseProjetService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour PhaseProjet.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'nom',
        'description',
        'code',
        'reference',
    ];

    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'ordre',
        'nom',
        'code',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'nom' => 'string',
        'code' => 'string',
    ];

    /**
     * Constructeur de BasePhaseProjetService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new PhaseProjet());
        $this->title = __('PkgCreationTache::phaseProjet.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(PhaseProjet $phaseProjet, int $limit = 10): array
    {
        $tachesCount = $phaseProjet->taches()->toBase()->count();
        $tachesPreview = $phaseProjet->taches()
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
            'taches_count' => $tachesCount,
            'taches_preview' => $tachesPreview,
        ];
    }
}
