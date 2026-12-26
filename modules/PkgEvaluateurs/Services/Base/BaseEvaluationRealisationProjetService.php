<?php
// Gapp v3



namespace Modules\PkgEvaluateurs\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgEvaluateurs\Models\EtatEvaluationProjet;
use Modules\PkgEvaluateurs\Models\Evaluateur;
use Modules\PkgEvaluateurs\Models\EvaluationRealisationProjet;
use Modules\PkgEvaluateurs\Services\EtatEvaluationProjetService;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;

/**
 * Service de base généré par Gapp pour l'entité EvaluationRealisationProjet.
 *
 * @gapp-version V3
 */
class BaseEvaluationRealisationProjetService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EvaluationRealisationProjet.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'realisation_projet_id',
        'evaluateur_id',
        'date_evaluation',
        'etat_evaluation_projet_id',
        'remarques',
        'reference',
    ];

    protected array $index_with_relations = ['realisationProjet', 'evaluateur', 'etatEvaluationProjet.sysColor'];
    protected array $dateTimeFields = ['date_evaluation'];
    protected array $manyToOneMeta = ['realisationProjet' => 'id', 'evaluateur' => 'nom', 'etatEvaluationProjet' => 'code'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'realisation_projet_id',
        'evaluateur_id',
        'etat_evaluation_projet_id',
    ];

    protected array $inlineFieldTypes = [
        'realisation_projet_id' => 'select',
        'evaluateur_id' => 'select',
        'etat_evaluation_projet_id' => 'select',
    ];

    /**
     * Constructeur de BaseEvaluationRealisationProjetService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EvaluationRealisationProjet());
        $this->title = __('PkgEvaluateurs::evaluationRealisationProjet.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'realisation_projet_id' => ['admin'],
            'evaluateur_id' => ['admin'],
            'date_evaluation' => ['admin'],
            'etat_evaluation_projet_id' => ['admin'],
        ];
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $realisationProjetService = new RealisationProjetService();
        $realisationProjetIds = $this->getAvailableFilterValues('realisation_projet_id');
        $realisationProjets = $realisationProjetService->getByIds($realisationProjetIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationProjets::realisationProjet.plural'),
            'realisation_projet_id',
            RealisationProjet::class,
            'id',
            $realisationProjets
        );

        if (!$this->shouldScopeByOwnership()) {
            $evaluateurService = new EvaluateurService();
            $evaluateurIds = $this->getAvailableFilterValues('evaluateur_id');
            $evaluateurs = $evaluateurService->getByIds($evaluateurIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgEvaluateurs::evaluateur.plural'),
                'evaluateur_id',
                Evaluateur::class,
                'nom',
                $evaluateurs
            );
        }

        $etatEvaluationProjetService = new EtatEvaluationProjetService();
        $etatEvaluationProjetIds = $this->getAvailableFilterValues('etat_evaluation_projet_id');
        $etatEvaluationProjets = $etatEvaluationProjetService->getByIds($etatEvaluationProjetIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgEvaluateurs::etatEvaluationProjet.plural'),
            'etat_evaluation_projet_id',
            EtatEvaluationProjet::class,
            'code',
            $etatEvaluationProjets
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(EvaluationRealisationProjet $evaluationRealisationProjet, int $limit = 10): array
    {
        $evaluationRealisationTachesCount = $evaluationRealisationProjet->evaluationRealisationTaches()->toBase()->count();
        $evaluationRealisationTachesPreview = $evaluationRealisationProjet->evaluationRealisationTaches()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'realisation_tache_id', 'evaluateur_id', 'note', 'message', 'evaluation_realisation_projet_id', 'reference'])
            ->map(static fn ($evaluationRealisationTache) => [
                'id' => $evaluationRealisationTache->id,
                'note' => $evaluationRealisationTache->note,
                'message' => $evaluationRealisationTache->message,
                'reference' => $evaluationRealisationTache->reference,
            ])
            ->values()
            ->all();

        return [
            'evaluationRealisationTaches_count' => $evaluationRealisationTachesCount,
            'evaluationRealisationTaches_preview' => $evaluationRealisationTachesPreview,
        ];
    }
}
