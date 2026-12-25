<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Service de base généré par Gapp pour l'entité Projet.
 *
 * @gapp-version V3
 */
class BaseProjetService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Projet.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'filiere_id',
        'ordre',
        'groupe_id',
        'session_formation_id',
        'titre',
        'travail_a_faire',
        'critere_de_travail',
        'formateur_id',
        'description',
        'reference',
        'is_auto_insert_chapitres',
        'is_auto_calcule_note_realisation',
        'is_session_formation',
    ];

    protected array $index_with_relations = ['filiere', 'groupe', 'sessionFormation', 'formateur'];
    protected array $booleanFields = ['is_auto_insert_chapitres', 'is_auto_calcule_note_realisation', 'is_session_formation'];
    protected array $manyToOneMeta = ['filiere' => 'code', 'groupe' => 'code', 'sessionFormation' => 'code', 'formateur' => 'nom'];
    protected string $labelAttribute = 'titre';
    protected array $immutableOnEditFields = ['filiere_id', 'groupe_id', 'session_formation_id'];

    protected array $inlineEditableFields = [
        'ordre',
        'titre',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'titre' => 'string',
    ];

    /**
     * Constructeur de BaseProjetService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Projet());
        $this->title = __('PkgCreationProjet::projet.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'formateur_id' => ['admin'],
        ];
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

        $sessionFormationService = new SessionFormationService();
        $sessionFormationIds = $this->getAvailableFilterValues('session_formation_id');
        $sessionFormations = $sessionFormationService->getByIds($sessionFormationIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgSessions::sessionFormation.plural'),
            'session_formation_id',
            SessionFormation::class,
            'code',
            $sessionFormations
        );

        if (!$this->shouldScopeByOwnership()) {
            $formateurService = new FormateurService();
            $formateurIds = $this->getAvailableFilterValues('formateur_id');
            $formateurs = $formateurService->getByIds($formateurIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgFormation::formateur.plural'),
                'formateur_id',
                Formateur::class,
                'nom',
                $formateurs
            );
        }
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Projet $projet, int $limit = 10): array
    {
        $mobilisationUasCount = $projet->mobilisationUas()->toBase()->count();
        $mobilisationUasPreview = $projet->mobilisationUas()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'unite_apprentissage_id', 'bareme_evaluation_prototype', 'bareme_evaluation_projet', 'criteres_evaluation_prototype', 'criteres_evaluation_projet', 'description', 'projet_id', 'reference'])
            ->map(static fn ($mobilisationUa) => [
                'id' => $mobilisationUa->id,
                'bareme_evaluation_prototype' => $mobilisationUa->bareme_evaluation_prototype,
                'bareme_evaluation_projet' => $mobilisationUa->bareme_evaluation_projet,
                'criteres_evaluation_prototype' => $mobilisationUa->criteres_evaluation_prototype,
                'criteres_evaluation_projet' => $mobilisationUa->criteres_evaluation_projet,
                'description' => $mobilisationUa->description,
                'reference' => $mobilisationUa->reference,
            ])
            ->values()
            ->all();

        $equipeProjetsCount = $projet->equipeProjets()->toBase()->count();
        $equipeProjetsPreview = $projet->equipeProjets()
            ->with(['apprenants:id,nom'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'nom', 'description', 'sys_color_id', 'reference', 'projet_id'])
            ->map(static fn ($equipeProjet) => [
                'id' => $equipeProjet->id,
                'nom' => $equipeProjet->nom,
                'description' => $equipeProjet->description,
                'reference' => $equipeProjet->reference,
                'apprenants' => $equipeProjet->apprenants->pluck('nom')->values()->all(),
            ])
            ->values()
            ->all();

        $tachesCount = $projet->taches()->toBase()->count();
        $tachesPreview = $projet->taches()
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

        $projetActifIdGroupeDashboardConfigsCount = $projet->projetActifIdGroupeDashboardConfigs()->toBase()->count();
        $projetActifIdGroupeDashboardConfigsPreview = $projet->projetActifIdGroupeDashboardConfigs()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'groupe_id', 'projet_actif_id', 'updated_by_user_id'])
            ->map(static fn ($groupeDashboardConfig) => [
                'id' => $groupeDashboardConfig->id,
            ])
            ->values()
            ->all();

        $livrablesCount = $projet->livrables()->toBase()->count();
        $livrablesPreview = $projet->livrables()
            ->with(['taches:id,titre'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'nature_livrable_id', 'titre', 'projet_id', 'description', 'reference', 'is_affichable_seulement_par_formateur'])
            ->map(static fn ($livrable) => [
                'id' => $livrable->id,
                'titre' => $livrable->titre,
                'description' => $livrable->description,
                'reference' => $livrable->reference,
                'is_affichable_seulement_par_formateur' => (bool) $livrable->is_affichable_seulement_par_formateur,
                'taches' => $livrable->taches->pluck('titre')->values()->all(),
            ])
            ->values()
            ->all();

        $resourcesCount = $projet->resources()->toBase()->count();
        $resourcesPreview = $projet->resources()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'nom', 'lien', 'description', 'projet_id', 'reference'])
            ->map(static fn ($resource) => [
                'id' => $resource->id,
                'nom' => $resource->nom,
                'lien' => $resource->lien,
                'description' => $resource->description,
                'reference' => $resource->reference,
            ])
            ->values()
            ->all();

        $affectationProjetsCount = $projet->affectationProjets()->toBase()->count();
        $affectationProjetsPreview = $projet->affectationProjets()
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

        return [
            'mobilisationUas_count' => $mobilisationUasCount,
            'mobilisationUas_preview' => $mobilisationUasPreview,
            'equipeProjets_count' => $equipeProjetsCount,
            'equipeProjets_preview' => $equipeProjetsPreview,
            'taches_count' => $tachesCount,
            'taches_preview' => $tachesPreview,
            'projetActifIdGroupeDashboardConfigs_count' => $projetActifIdGroupeDashboardConfigsCount,
            'projetActifIdGroupeDashboardConfigs_preview' => $projetActifIdGroupeDashboardConfigsPreview,
            'livrables_count' => $livrablesCount,
            'livrables_preview' => $livrablesPreview,
            'resources_count' => $resourcesCount,
            'resources_preview' => $resourcesPreview,
            'affectationProjets_count' => $affectationProjetsCount,
            'affectationProjets_preview' => $affectationProjetsPreview,
        ];
    }

    public function clonerProjet(int $projetId)
    {
        $projet = $this->find($projetId);
        if (!$projet) {
            return false;
        }
        $value = $projet->save();
        $this->pushServiceMessage('info', 'Traitement', 'Résultat du traitement');
        return $value;
    }
}
