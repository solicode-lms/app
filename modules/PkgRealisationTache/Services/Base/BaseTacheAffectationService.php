<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationTache\Models\TacheAffectation;

/**
 * Service de base généré par Gapp pour l'entité TacheAffectation.
 *
 * @gapp-version V3
 */
class BaseTacheAffectationService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour TacheAffectation.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'tache_id',
        'affectation_projet_id',
        'pourcentage_realisation_cache',
        'seuil_live_coding',
        'apprenant_live_coding_cache',
        'reference',
        'date_fin_live_coding_collectif',
    ];

    protected array $index_with_relations = ['tache', 'affectationProjet'];
    protected array $dateTimeFields = ['date_fin_live_coding_collectif'];
    protected array $manyToOneMeta = ['tache' => 'titre', 'affectationProjet' => 'id'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'tache_id',
        'affectation_projet_id',
        'pourcentage_realisation_cache',
    ];

    protected array $inlineFieldTypes = [
        'tache_id' => 'select',
        'affectation_projet_id' => 'select',
        'pourcentage_realisation_cache' => 'number',
    ];

    /**
     * Constructeur de BaseTacheAffectationService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new TacheAffectation());
        $this->title = __('PkgRealisationTache::tacheAffectation.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $tacheService = new TacheService();
        $tacheIds = $this->getAvailableFilterValues('tache_id');
        $taches = $tacheService->getByIds($tacheIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCreationTache::tache.plural'),
            'tache_id',
            Tache::class,
            'titre',
            $taches
        );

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

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(TacheAffectation $tacheAffectation, int $limit = 10): array
    {
        $realisationTachesCount = $tacheAffectation->realisationTaches()->toBase()->count();
        $realisationTachesPreview = $tacheAffectation->realisationTaches()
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
            'realisationTaches_count' => $realisationTachesCount,
            'realisationTaches_preview' => $realisationTachesPreview,
        ];
    }
}
