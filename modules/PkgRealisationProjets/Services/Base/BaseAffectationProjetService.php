<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Models\SousGroupe;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgApprenants\Services\SousGroupeService;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;

/**
 * Service de base généré par Gapp pour l'entité AffectationProjet.
 *
 * @gapp-version V3
 */
class BaseAffectationProjetService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour AffectationProjet.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'projet_id',
        'groupe_id',
        'sous_groupe_id',
        'cache_date_lancement',
        'annee_formation_id',
        'date_debut',
        'date_fin_live_coding_collectif',
        'date_fin',
        'seuil_blocage_minutes',
        'seuil_live_coding',
        'is_formateur_evaluateur',
        'reference',
        'echelle_note_cible',
        'description',
    ];

    protected array $index_with_relations = ['projet', 'groupe', 'sousGroupe', 'anneeFormation', 'evaluateurs'];
    protected array $manyToManyFields = ['evaluateurs'];
    protected array $booleanFields = ['is_formateur_evaluateur'];
    protected array $dateTimeFields = ['cache_date_lancement', 'date_debut', 'date_fin_live_coding_collectif', 'date_fin'];
    protected array $manyToOneMeta = ['projet' => 'titre', 'groupe' => 'code', 'sousGroupe' => 'nom', 'anneeFormation' => 'titre'];
    protected array $manyToManyMeta = ['evaluateurs' => 'nom'];
    protected string $labelAttribute = 'id';
    protected array $readOnlyFields = ['projet_id', 'groupe_id'];

    protected array $inlineEditableFields = [
        'date_debut',
        'date_fin',
    ];

    protected array $inlineFieldTypes = [
        'date_debut' => 'date',
        'date_fin' => 'date',
    ];

    /**
     * Constructeur de BaseAffectationProjetService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new AffectationProjet());
        $this->title = __('PkgRealisationProjets::affectationProjet.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'projet_id' => ['admin', 'formateur'],
            'groupe_id' => ['formateur', 'admin'],
        ];
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        if (!$this->shouldScopeByOwnership()) {
            $projetService = new ProjetService();
            $projetIds = $this->getAvailableFilterValues('projet_id');
            $projets = $projetService->getByIds($projetIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgCreationProjet::projet.plural'),
                'projet_id',
                Projet::class,
                'titre',
                $projets
            );
        }

        $groupeService = new GroupeService();
        $groupeIds = $this->getAvailableFilterValues('groupe_id');
        $groupes = $groupeService->getByIds($groupeIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprenants::groupe.plural'),
            'groupe_id',
            Groupe::class,
            'code',
            $groupes
        );

        $sousGroupeService = new SousGroupeService();
        $sousGroupeIds = $this->getAvailableFilterValues('sous_groupe_id');
        $sousGroupes = $sousGroupeService->getByIds($sousGroupeIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprenants::sousGroupe.plural'),
            'sous_groupe_id',
            SousGroupe::class,
            'nom',
            $sousGroupes
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(AffectationProjet $affectationProjet, int $limit = 10): array
    {
        $realisationProjetsCount = $affectationProjet->realisationProjets()->toBase()->count();
        $realisationProjetsPreview = $affectationProjet->realisationProjets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'affectation_projet_id', 'apprenant_id', 'etats_realisation_projet_id', 'cache_date_premiere_soumission', 'progression_validation_cache', 'cache_date_lancement', 'note_cache', 'date_debut', 'cache_nombre_tentatives_prototype', 'date_fin', 'cache_est_valide_prototype_premier_essai', 'cache_date_validation_prototype', 'bareme_cache', 'progression_execution_cache', 'rapport', 'reference'])
            ->map(static fn ($realisationProjet) => [
                'id' => $realisationProjet->id,
                'progression_validation_cache' => $realisationProjet->progression_validation_cache,
                'note_cache' => $realisationProjet->note_cache,
                'cache_nombre_tentatives_prototype' => $realisationProjet->cache_nombre_tentatives_prototype,
                'bareme_cache' => $realisationProjet->bareme_cache,
                'progression_execution_cache' => $realisationProjet->progression_execution_cache,
                'rapport' => $realisationProjet->rapport,
                'reference' => $realisationProjet->reference,
                'cache_est_valide_prototype_premier_essai' => (bool) $realisationProjet->cache_est_valide_prototype_premier_essai,
                'cache_date_premiere_soumission' => $realisationProjet->cache_date_premiere_soumission
                    ? Carbon::parse($realisationProjet->cache_date_premiere_soumission)->format('Y-m-d H:i')
                    : null,
                'cache_date_lancement' => $realisationProjet->cache_date_lancement
                    ? Carbon::parse($realisationProjet->cache_date_lancement)->format('Y-m-d H:i')
                    : null,
                'date_debut' => $realisationProjet->date_debut
                    ? Carbon::parse($realisationProjet->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationProjet->date_fin
                    ? Carbon::parse($realisationProjet->date_fin)->format('Y-m-d H:i')
                    : null,
                'cache_date_validation_prototype' => $realisationProjet->cache_date_validation_prototype
                    ? Carbon::parse($realisationProjet->cache_date_validation_prototype)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $affectationQcmProjetsCount = $affectationProjet->affectationQcmProjets()->toBase()->count();
        $affectationQcmProjetsPreview = $affectationProjet->affectationQcmProjets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'qcm_id', 'affectation_projet_id', 'date_affectation', 'saise_automatique_note_qcm'])
            ->map(static fn ($affectationQcmProjet) => [
                'id' => $affectationQcmProjet->id,
                'reference' => $affectationQcmProjet->reference,
                'saise_automatique_note_qcm' => (bool) $affectationQcmProjet->saise_automatique_note_qcm,
                'date_affectation' => $affectationQcmProjet->date_affectation
                    ? Carbon::parse($affectationQcmProjet->date_affectation)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $tacheAffectationsCount = $affectationProjet->tacheAffectations()->toBase()->count();
        $tacheAffectationsPreview = $affectationProjet->tacheAffectations()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'tache_id', 'affectation_projet_id', 'pourcentage_realisation_cache', 'seuil_live_coding', 'apprenant_live_coding_cache', 'reference'])
            ->map(static fn ($tacheAffectation) => [
                'id' => $tacheAffectation->id,
                'pourcentage_realisation_cache' => $tacheAffectation->pourcentage_realisation_cache,
                'seuil_live_coding' => $tacheAffectation->seuil_live_coding,
                'apprenant_live_coding_cache' => $tacheAffectation->apprenant_live_coding_cache,
                'reference' => $tacheAffectation->reference,
            ])
            ->values()
            ->all();

        return [
            'realisationProjets_count' => $realisationProjetsCount,
            'realisationProjets_preview' => $realisationProjetsPreview,
            'affectationQcmProjets_count' => $affectationQcmProjetsCount,
            'affectationQcmProjets_preview' => $affectationQcmProjetsPreview,
            'tacheAffectations_count' => $tacheAffectationsCount,
            'tacheAffectations_preview' => $tacheAffectationsPreview,
        ];
    }

    public function exportPV(int $affectationProjetId)
    {
        $affectationProjet = $this->find($affectationProjetId);
        if (!$affectationProjet) {
            return false;
        }
        $value = $affectationProjet->save();
        $this->pushServiceMessage('info', 'Traitement', 'Résultat du traitement');
        return $value;
    }
}
