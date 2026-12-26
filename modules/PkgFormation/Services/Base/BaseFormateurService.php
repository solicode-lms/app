<?php
// Gapp v3



namespace Modules\PkgFormation\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\Specialite;
use Modules\PkgFormation\Services\SpecialiteService;

/**
 * Service de base généré par Gapp pour l'entité Formateur.
 *
 * @gapp-version V3
 */
class BaseFormateurService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Formateur.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'matricule',
        'nom',
        'prenom',
        'prenom_arab',
        'nom_arab',
        'email',
        'tele_num',
        'adresse',
        'diplome',
        'echelle',
        'echelon',
        'profile_image',
        'user_id',
        'reference',
    ];

    protected array $index_with_relations = ['user', 'specialites', 'groupes'];
    protected array $manyToManyFields = ['specialites', 'groupes'];
    protected array $manyToOneMeta = ['user' => 'name'];
    protected array $manyToManyMeta = ['specialites' => 'nom', 'groupes' => 'code'];
    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'nom',
        'prenom',
    ];

    protected array $inlineFieldTypes = [
        'nom' => 'string',
        'prenom' => 'string',
    ];

    /**
     * Constructeur de BaseFormateurService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Formateur());
        $this->title = __('PkgFormation::formateur.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $specialiteService = new SpecialiteService();
        $specialiteIds = $this->getAvailableFilterValues('specialites.id');
        $specialites = $specialiteService->getByIds($specialiteIds);

        $this->fieldsFilterable[] = $this->generateManyToManyFilter(
            __('PkgFormation::specialite.plural'),
            'specialite_id',
            Specialite::class,
            'nom',
            $specialites
        );

        $groupeService = new GroupeService();
        $groupeIds = $this->getAvailableFilterValues('groupes.id');
        $groupes = $groupeService->getByIds($groupeIds);

        $this->fieldsFilterable[] = $this->generateManyToManyFilter(
            __('PkgApprenants::groupe.plural'),
            'groupe_id',
            Groupe::class,
            'code',
            $groupes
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

        $specialites = Specialite::query()
            ->withCount('formateurs')
            ->orderByDesc('formateurs_count')
            ->orderBy('nom')
            ->get(['id', 'nom']);

        foreach ($specialites as $specialite) {
            if ((int) $specialite->formateurs_count <= 0) {
                continue;
            }

            $stats[] = [
                'icon' => 'fas fa-chart-pie',
                'label' => $specialite->nom,
                'code' => 'specialite_' . $specialite->id,
                'value' => (int) $specialite->formateurs_count,
                'filterField' => 'specialite_id',
                'filterValue' => (string) $specialite->id,
            ];
        }

        return $stats;
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Formateur $formateur, int $limit = 10): array
    {
        $chapitresCount = $formateur->chapitres()->toBase()->count();
        $chapitresPreview = $formateur->chapitres()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'code', 'nom', 'unite_apprentissage_id', 'duree_en_heure', 'isOfficiel', 'lien', 'description', 'etape', 'type_chapitre', 'formateur_id', 'reference', 'is_imitation_ua'])
            ->map(static fn ($chapitre) => [
                'id' => $chapitre->id,
                'ordre' => $chapitre->ordre,
                'code' => $chapitre->code,
                'nom' => $chapitre->nom,
                'duree_en_heure' => $chapitre->duree_en_heure,
                'lien' => $chapitre->lien,
                'description' => $chapitre->description,
                'etape' => $chapitre->etape,
                'type_chapitre' => $chapitre->type_chapitre,
                'reference' => $chapitre->reference,
                'isOfficiel' => (bool) $chapitre->isOfficiel,
                'is_imitation_ua' => (bool) $chapitre->is_imitation_ua,
            ])
            ->values()
            ->all();

        $commentaireRealisationTachesCount = $formateur->commentaireRealisationTaches()->toBase()->count();
        $commentaireRealisationTachesPreview = $formateur->commentaireRealisationTaches()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'commentaire', 'dateCommentaire', 'reference', 'realisation_tache_id', 'formateur_id', 'apprenant_id'])
            ->map(static fn ($commentaireRealisationTache) => [
                'id' => $commentaireRealisationTache->id,
                'commentaire' => $commentaireRealisationTache->commentaire,
                'reference' => $commentaireRealisationTache->reference,
                'dateCommentaire' => $commentaireRealisationTache->dateCommentaire
                    ? Carbon::parse($commentaireRealisationTache->dateCommentaire)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $etatRealisationTachesCount = $formateur->etatRealisationTaches()->toBase()->count();
        $etatRealisationTachesPreview = $formateur->etatRealisationTaches()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'nom', 'workflow_tache_id', 'sys_color_id', 'is_editable_only_by_formateur', 'reference', 'formateur_id', 'description'])
            ->map(static fn ($etatRealisationTache) => [
                'id' => $etatRealisationTache->id,
                'ordre' => $etatRealisationTache->ordre,
                'nom' => $etatRealisationTache->nom,
                'reference' => $etatRealisationTache->reference,
                'description' => $etatRealisationTache->description,
                'is_editable_only_by_formateur' => (bool) $etatRealisationTache->is_editable_only_by_formateur,
            ])
            ->values()
            ->all();

        $emploiTempsCount = $formateur->emploiTemps()->toBase()->count();
        $emploiTempsPreview = $formateur->emploiTemps()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'titre', 'date_debut', 'date_fin', 'formateur_id', 'annee_formation_id', 'remarque', 'est_actif', 'gestion_automatique_absence'])
            ->map(static fn ($emploiTemp) => [
                'id' => $emploiTemp->id,
                'reference' => $emploiTemp->reference,
                'titre' => $emploiTemp->titre,
                'remarque' => $emploiTemp->remarque,
                'est_actif' => (bool) $emploiTemp->est_actif,
                'gestion_automatique_absence' => (bool) $emploiTemp->gestion_automatique_absence,
                'date_debut' => $emploiTemp->date_debut
                    ? Carbon::parse($emploiTemp->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $emploiTemp->date_fin
                    ? Carbon::parse($emploiTemp->date_fin)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $projetsCount = $formateur->projets()->toBase()->count();
        $projetsPreview = $formateur->projets()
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

        $logActiviteFormateursCount = $formateur->logActiviteFormateurs()->toBase()->count();
        $logActiviteFormateursPreview = $formateur->logActiviteFormateurs()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'formateur_id', 'type_activite', 'duree_secondes', 'date_activite', 'semaine_annee', 'reference'])
            ->map(static fn ($logActiviteFormateur) => [
                'id' => $logActiviteFormateur->id,
                'type_activite' => $logActiviteFormateur->type_activite,
                'duree_secondes' => $logActiviteFormateur->duree_secondes,
                'semaine_annee' => $logActiviteFormateur->semaine_annee,
                'reference' => $logActiviteFormateur->reference,
                'date_activite' => $logActiviteFormateur->date_activite
                    ? Carbon::parse($logActiviteFormateur->date_activite)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $qcmsCount = $formateur->qcms()->toBase()->count();
        $qcmsPreview = $formateur->qcms()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'titre', 'description', 'duree_minutes', 'is_duree_limitee', 'is_publie', 'formateur_id'])
            ->map(static fn ($qcm) => [
                'id' => $qcm->id,
                'reference' => $qcm->reference,
                'titre' => $qcm->titre,
                'description' => $qcm->description,
                'duree_minutes' => $qcm->duree_minutes,
                'is_duree_limitee' => (bool) $qcm->is_duree_limitee,
                'is_publie' => (bool) $qcm->is_publie,
            ])
            ->values()
            ->all();

        $suiviAccompagnementsCount = $formateur->suiviAccompagnements()->toBase()->count();
        $suiviAccompagnementsPreview = $formateur->suiviAccompagnements()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'realisation_tache_id', 'type_remediation', 'formateur_id', 'est_traite', 'diagnostic', 'traite_le', 'constat_accompagnement', 'est_resolu', 'reference'])
            ->map(static fn ($suiviAccompagnement) => [
                'id' => $suiviAccompagnement->id,
                'type_remediation' => $suiviAccompagnement->type_remediation,
                'diagnostic' => $suiviAccompagnement->diagnostic,
                'constat_accompagnement' => $suiviAccompagnement->constat_accompagnement,
                'reference' => $suiviAccompagnement->reference,
                'est_traite' => (bool) $suiviAccompagnement->est_traite,
                'est_resolu' => (bool) $suiviAccompagnement->est_resolu,
                'traite_le' => $suiviAccompagnement->traite_le
                    ? Carbon::parse($suiviAccompagnement->traite_le)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'chapitres_count' => $chapitresCount,
            'chapitres_preview' => $chapitresPreview,
            'commentaireRealisationTaches_count' => $commentaireRealisationTachesCount,
            'commentaireRealisationTaches_preview' => $commentaireRealisationTachesPreview,
            'etatRealisationTaches_count' => $etatRealisationTachesCount,
            'etatRealisationTaches_preview' => $etatRealisationTachesPreview,
            'emploiTemps_count' => $emploiTempsCount,
            'emploiTemps_preview' => $emploiTempsPreview,
            'projets_count' => $projetsCount,
            'projets_preview' => $projetsPreview,
            'logActiviteFormateurs_count' => $logActiviteFormateursCount,
            'logActiviteFormateurs_preview' => $logActiviteFormateursPreview,
            'qcms_count' => $qcmsCount,
            'qcms_preview' => $qcmsPreview,
            'suiviAccompagnements_count' => $suiviAccompagnementsCount,
            'suiviAccompagnements_preview' => $suiviAccompagnementsPreview,
        ];
    }

    public function initPassword(int $formateurId)
    {
        $formateur = $this->find($formateurId);
        if (!$formateur) {
            return false;
        }
        $value = $formateur->save();
        $this->pushServiceMessage('info', 'Traitement', 'Résultat du traitement');
        return $value;
    }
}
