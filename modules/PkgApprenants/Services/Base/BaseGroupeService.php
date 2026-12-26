<?php
// Gapp v3



namespace Modules\PkgApprenants\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;

/**
 * Service de base généré par Gapp pour l'entité Groupe.
 *
 * @gapp-version V3
 */
class BaseGroupeService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Groupe.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'code',
        'nom',
        'description',
        'filiere_id',
        'annee_formation_id',
        'reference',
    ];

    protected array $index_with_relations = ['filiere', 'anneeFormation', 'apprenants', 'formateurs'];
    protected array $manyToManyFields = ['apprenants', 'formateurs'];
    protected array $manyToOneMeta = ['filiere' => 'code', 'anneeFormation' => 'titre'];
    protected array $manyToManyMeta = ['apprenants' => 'nom', 'formateurs' => 'nom'];
    protected string $labelAttribute = 'code';

    protected array $inlineEditableFields = [
        'code',
        'filiere_id',
    ];

    protected array $inlineFieldTypes = [
        'code' => 'string',
        'filiere_id' => 'select',
    ];

    /**
     * Constructeur de BaseGroupeService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Groupe());
        $this->title = __('PkgApprenants::groupe.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $filiereService = new FiliereService();
        $filiereIds = $this->getAvailableFilterValues('filiere_id');
        $filieres = $filiereService->getByIds($filiereIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::filiere.plural'),
            'filiere_id',
            Filiere::class,
            'code',
            $filieres
        );

        $anneeFormationService = new AnneeFormationService();
        $anneeFormationIds = $this->getAvailableFilterValues('annee_formation_id');
        $anneeFormations = $anneeFormationService->getByIds($anneeFormationIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::anneeFormation.plural'),
            'annee_formation_id',
            AnneeFormation::class,
            'titre',
            $anneeFormations
        );
    }

    /**
     * Retourne le total global et la répartition par relation pour le DataGrid V3.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getIndexStats(): array
    {
        $stats = parent::getIndexStats();

        $filieres = Filiere::query()
            ->withCount('groupes')
            ->orderByDesc('groupes_count')
            ->orderBy('code')
            ->get(['id', 'code']);

        foreach ($filieres as $filiere) {
            if ((int) $filiere->groupes_count <= 0) {
                continue;
            }

            $stats[] = [
                'icon' => 'fas fa-chart-pie',
                'label' => $filiere->code,
                'code' => 'filiere_' . $filiere->id,
                'value' => (int) $filiere->groupes_count,
                'filterField' => 'filiere_id',
                'filterValue' => (string) $filiere->id,
            ];
        }

        return $stats;
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Groupe $groupe, int $limit = 10): array
    {
        $affectationProjetsCount = $groupe->affectationProjets()->toBase()->count();
        $affectationProjetsPreview = $groupe->affectationProjets()
            ->with(['evaluateurs:id,nom'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'projet_id', 'groupe_id', 'cache_date_lancement', 'annee_formation_id', 'date_debut', 'date_fin_live_coding_collectif', 'date_fin', 'seuil_blocage_minutes', 'seuil_live_coding', 'is_formateur_evaluateur', 'reference', 'echelle_note_cible', 'description'])
            ->map(static fn ($affectationProjet) => [
                'id' => $affectationProjet->id,
                'seuil_blocage_minutes' => $affectationProjet->seuil_blocage_minutes,
                'seuil_live_coding' => $affectationProjet->seuil_live_coding,
                'reference' => $affectationProjet->reference,
                'echelle_note_cible' => $affectationProjet->echelle_note_cible,
                'description' => $affectationProjet->description,
                'is_formateur_evaluateur' => (bool) $affectationProjet->is_formateur_evaluateur,
                'cache_date_lancement' => $affectationProjet->cache_date_lancement
                    ? Carbon::parse($affectationProjet->cache_date_lancement)->format('Y-m-d H:i')
                    : null,
                'date_debut' => $affectationProjet->date_debut
                    ? Carbon::parse($affectationProjet->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin_live_coding_collectif' => $affectationProjet->date_fin_live_coding_collectif
                    ? Carbon::parse($affectationProjet->date_fin_live_coding_collectif)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $affectationProjet->date_fin
                    ? Carbon::parse($affectationProjet->date_fin)->format('Y-m-d H:i')
                    : null,
                'evaluateurs' => $affectationProjet->evaluateurs->pluck('nom')->values()->all(),
            ])
            ->values()
            ->all();

        $bordereauxOfficielsCount = $groupe->bordereauxOfficiels()->toBase()->count();
        $bordereauxOfficielsPreview = $groupe->bordereauxOfficiels()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'module_id', 'groupe_id', 'annee_formation_id', 'nb_apprenants', 'taux_conformite_calcul', 'statut', 'date_scellement', 'hash_signature', 'genere_par_user_id'])
            ->map(static fn ($bordereauxOfficiel) => [
                'id' => $bordereauxOfficiel->id,
                'reference' => $bordereauxOfficiel->reference,
                'nb_apprenants' => $bordereauxOfficiel->nb_apprenants,
                'taux_conformite_calcul' => $bordereauxOfficiel->taux_conformite_calcul,
                'statut' => $bordereauxOfficiel->statut,
                'hash_signature' => $bordereauxOfficiel->hash_signature,
                'date_scellement' => $bordereauxOfficiel->date_scellement
                    ? Carbon::parse($bordereauxOfficiel->date_scellement)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $projetsCount = $groupe->projets()->toBase()->count();
        $projetsPreview = $groupe->projets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'filiere_id', 'ordre', 'groupe_id', 'session_formation_id', 'titre', 'travail_a_faire', 'critere_de_travail', 'formateur_id', 'description', 'reference', 'is_auto_insert_chapitres', 'is_auto_calcule_note_realisation', 'is_session_formation'])
            ->map(static fn ($projet) => [
                'id' => $projet->id,
                'ordre' => $projet->ordre,
                'titre' => $projet->titre,
                'travail_a_faire' => $projet->travail_a_faire,
                'critere_de_travail' => $projet->critere_de_travail,
                'description' => $projet->description,
                'reference' => $projet->reference,
                'is_auto_insert_chapitres' => (bool) $projet->is_auto_insert_chapitres,
                'is_auto_calcule_note_realisation' => (bool) $projet->is_auto_calcule_note_realisation,
                'is_session_formation' => (bool) $projet->is_session_formation,
            ])
            ->values()
            ->all();

        $sousGroupesCount = $groupe->sousGroupes()->toBase()->count();
        $sousGroupesPreview = $groupe->sousGroupes()
            ->with(['apprenants:id,nom'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'nom', 'description', 'groupe_id'])
            ->map(static fn ($sousGroupe) => [
                'id' => $sousGroupe->id,
                'reference' => $sousGroupe->reference,
                'nom' => $sousGroupe->nom,
                'description' => $sousGroupe->description,
                'apprenants' => $sousGroupe->apprenants->pluck('nom')->values()->all(),
            ])
            ->values()
            ->all();

        $groupeDashboardConfigsCount = $groupe->groupeDashboardConfigs()->toBase()->count();
        $groupeDashboardConfigsPreview = $groupe->groupeDashboardConfigs()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'groupe_id', 'projet_actif_id', 'updated_by_user_id'])
            ->map(static fn ($groupeDashboardConfig) => [
                'id' => $groupeDashboardConfig->id,
            ])
            ->values()
            ->all();

        $groupeDashboardWidgetsCount = $groupe->groupeDashboardWidgets()->toBase()->count();
        $groupeDashboardWidgetsPreview = $groupe->groupeDashboardWidgets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'groupe_id', 'widget_id', 'is_active', 'is_obligatoire', 'updated_by_user_id'])
            ->map(static fn ($groupeDashboardWidget) => [
                'id' => $groupeDashboardWidget->id,
                'is_active' => (bool) $groupeDashboardWidget->is_active,
                'is_obligatoire' => (bool) $groupeDashboardWidget->is_obligatoire,
            ])
            ->values()
            ->all();

        $seancePlanningsCount = $groupe->seancePlannings()->toBase()->count();
        $seancePlanningsPreview = $groupe->seancePlannings()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'emploi_temps_id', 'groupe_id', 'jour_semaine', 'code_seance', 'est_confirmee', 'remarque'])
            ->map(static fn ($seancePlanning) => [
                'id' => $seancePlanning->id,
                'reference' => $seancePlanning->reference,
                'code_seance' => $seancePlanning->code_seance,
                'remarque' => $seancePlanning->remarque,
                'jour_semaine' => (bool) $seancePlanning->jour_semaine,
                'est_confirmee' => (bool) $seancePlanning->est_confirmee,
            ])
            ->values()
            ->all();

        return [
            'affectationProjets_count' => $affectationProjetsCount,
            'affectationProjets_preview' => $affectationProjetsPreview,
            'bordereauxOfficiels_count' => $bordereauxOfficielsCount,
            'bordereauxOfficiels_preview' => $bordereauxOfficielsPreview,
            'projets_count' => $projetsCount,
            'projets_preview' => $projetsPreview,
            'sousGroupes_count' => $sousGroupesCount,
            'sousGroupes_preview' => $sousGroupesPreview,
            'groupeDashboardConfigs_count' => $groupeDashboardConfigsCount,
            'groupeDashboardConfigs_preview' => $groupeDashboardConfigsPreview,
            'groupeDashboardWidgets_count' => $groupeDashboardWidgetsCount,
            'groupeDashboardWidgets_preview' => $groupeDashboardWidgetsPreview,
            'seancePlannings_count' => $seancePlanningsCount,
            'seancePlannings_preview' => $seancePlanningsPreview,
        ];
    }
}
