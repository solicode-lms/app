<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\EtatsRealisationProjetService;

/**
 * Service de base généré par Gapp pour l'entité RealisationProjet.
 *
 * @gapp-version V3
 */
class BaseRealisationProjetService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour RealisationProjet.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'affectation_projet_id',
        'apprenant_id',
        'etats_realisation_projet_id',
        'cache_date_premiere_soumission',
        'progression_validation_cache',
        'cache_date_lancement',
        'note_cache',
        'date_debut',
        'cache_nombre_tentatives_prototype',
        'date_fin',
        'cache_est_valide_prototype_premier_essai',
        'cache_date_validation_prototype',
        'bareme_cache',
        'progression_execution_cache',
        'rapport',
        'reference',
    ];

    protected array $index_with_relations = ['affectationProjet', 'apprenant', 'etatsRealisationProjet.sysColor'];
    protected array $booleanFields = ['cache_est_valide_prototype_premier_essai'];
    protected array $dateTimeFields = ['cache_date_premiere_soumission', 'cache_date_lancement', 'date_debut', 'date_fin', 'cache_date_validation_prototype'];
    protected array $manyToOneMeta = ['affectationProjet' => 'id', 'apprenant' => 'nom', 'etatsRealisationProjet' => 'code'];
    protected string $labelAttribute = 'id';
    protected array $readOnlyFields = ['affectation_projet_id', 'apprenant_id'];

    protected array $inlineEditableFields = [
        'etats_realisation_projet_id',
    ];

    protected array $inlineFieldTypes = [
        'etats_realisation_projet_id' => 'select',
    ];

    /**
     * Constructeur de BaseRealisationProjetService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new RealisationProjet());
        $this->title = __('PkgRealisationProjets::realisationProjet.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'affectation_projet_id' => ['root'],
            'apprenant_id' => ['root'],
            'etats_realisation_projet_id' => ['root', 'formateur'],
            'progression_validation_cache' => ['root'],
            'note_cache' => ['root'],
            'date_debut' => ['root'],
            'date_fin' => ['root'],
            'bareme_cache' => ['root'],
            'progression_execution_cache' => ['root'],
        ];
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        if (!$this->shouldScopeByOwnership()) {
            $affectationProjetService = new AffectationProjetService();
            $affectationProjetIds = $this->getAvailableFilterValues('affectation_projet_id');
            $affectationProjets = $affectationProjetService->getByIds($affectationProjetIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgRealisationProjets::affectationProjet.plural'),
                'affectation_projet_id',
                AffectationProjet::class,
                'id',
                $affectationProjets
            );
        }

        if (!$this->shouldScopeByOwnership()) {
            $apprenantService = new ApprenantService();
            $apprenantIds = $this->getAvailableFilterValues('apprenant_id');
            $apprenants = $apprenantService->getByIds($apprenantIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgApprenants::apprenant.plural'),
                'apprenant_id',
                Apprenant::class,
                'nom',
                $apprenants
            );
        }

        $etatsRealisationProjetService = new EtatsRealisationProjetService();
        $etatsRealisationProjetIds = $this->getAvailableFilterValues('etats_realisation_projet_id');
        $etatsRealisationProjets = $etatsRealisationProjetService->getByIds($etatsRealisationProjetIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationProjets::etatsRealisationProjet.plural'),
            'etats_realisation_projet_id',
            EtatsRealisationProjet::class,
            'code',
            $etatsRealisationProjets
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(RealisationProjet $realisationProjet, int $limit = 10): array
    {
        $livrablesRealisationsCount = $realisationProjet->livrablesRealisations()->toBase()->count();
        $livrablesRealisationsPreview = $realisationProjet->livrablesRealisations()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'livrable_id', 'lien', 'titre', 'description', 'realisation_projet_id', 'reference'])
            ->map(static fn ($livrablesRealisation) => [
                'id' => $livrablesRealisation->id,
                'lien' => $livrablesRealisation->lien,
                'titre' => $livrablesRealisation->titre,
                'description' => $livrablesRealisation->description,
                'reference' => $livrablesRealisation->reference,
            ])
            ->values()
            ->all();

        $evaluationRealisationProjetsCount = $realisationProjet->evaluationRealisationProjets()->toBase()->count();
        $evaluationRealisationProjetsPreview = $realisationProjet->evaluationRealisationProjets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'realisation_projet_id', 'evaluateur_id', 'date_evaluation', 'etat_evaluation_projet_id', 'remarques', 'reference'])
            ->map(static fn ($evaluationRealisationProjet) => [
                'id' => $evaluationRealisationProjet->id,
                'remarques' => $evaluationRealisationProjet->remarques,
                'reference' => $evaluationRealisationProjet->reference,
                'date_evaluation' => $evaluationRealisationProjet->date_evaluation
                    ? Carbon::parse($evaluationRealisationProjet->date_evaluation)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $realisationTachesCount = $realisationProjet->realisationTaches()->toBase()->count();
        $realisationTachesPreview = $realisationProjet->realisationTaches()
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
            'livrablesRealisations_count' => $livrablesRealisationsCount,
            'livrablesRealisations_preview' => $livrablesRealisationsPreview,
            'evaluationRealisationProjets_count' => $evaluationRealisationProjetsCount,
            'evaluationRealisationProjets_preview' => $evaluationRealisationProjetsPreview,
            'realisationTaches_count' => $realisationTachesCount,
            'realisationTaches_preview' => $realisationTachesPreview,
        ];
    }
}
