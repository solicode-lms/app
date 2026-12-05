<?php
// Gapp v3



namespace Modules\PkgFormation\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgFormation\Models\AnneeFormation;

/**
 * Service de base généré par Gapp pour l'entité AnneeFormation.
 *
 * @gapp-version V3
 */
class BaseAnneeFormationService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour AnneeFormation.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'titre',
        'date_debut',
        'date_fin',
        'reference',
    ];

    protected array $dateTimeFields = ['date_debut', 'date_fin'];
    protected string $labelAttribute = 'titre';

    protected array $inlineEditableFields = [
        'titre',
        'date_debut',
        'date_fin',
    ];

    protected array $inlineFieldTypes = [
        'titre' => 'string',
        'date_debut' => 'date',
        'date_fin' => 'date',
    ];

    /**
     * Constructeur de BaseAnneeFormationService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new AnneeFormation());
        $this->title = __('PkgFormation::anneeFormation.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(AnneeFormation $anneeFormation, int $limit = 10): array
    {
        $affectationProjetsCount = $anneeFormation->affectationProjets()->toBase()->count();
        $affectationProjetsPreview = $anneeFormation->affectationProjets()
            ->with(['evaluateurs:id,nom'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'projet_id', 'groupe_id', 'sous_groupe_id', 'cache_date_lancement', 'annee_formation_id', 'date_debut', 'date_fin_live_coding_collectif', 'date_fin', 'seuil_blocage_minutes', 'seuil_live_coding', 'is_formateur_evaluateur', 'reference', 'echelle_note_cible', 'description'])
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

        $bordereauxOfficielsCount = $anneeFormation->bordereauxOfficiels()->toBase()->count();
        $bordereauxOfficielsPreview = $anneeFormation->bordereauxOfficiels()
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

        $groupesCount = $anneeFormation->groupes()->toBase()->count();
        $groupesPreview = $anneeFormation->groupes()
            ->with(['apprenants:id,nom', 'formateurs:id,nom'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'code', 'nom', 'description', 'filiere_id', 'annee_formation_id', 'reference'])
            ->map(static fn ($groupe) => [
                'id' => $groupe->id,
                'code' => $groupe->code,
                'nom' => $groupe->nom,
                'description' => $groupe->description,
                'reference' => $groupe->reference,
                'apprenants' => $groupe->apprenants->pluck('nom')->values()->all(),
                'formateurs' => $groupe->formateurs->pluck('nom')->values()->all(),
            ])
            ->values()
            ->all();

        $emploiTempsCount = $anneeFormation->emploiTemps()->toBase()->count();
        $emploiTempsPreview = $anneeFormation->emploiTemps()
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

        $sessionFormationsCount = $anneeFormation->sessionFormations()->toBase()->count();
        $sessionFormationsPreview = $anneeFormation->sessionFormations()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'titre', 'code', 'thematique', 'filiere_id', 'objectifs_pedagogique', 'titre_prototype', 'description_prototype', 'contraintes_prototype', 'titre_projet', 'description_projet', 'contraintes_projet', 'remarques', 'date_debut', 'date_fin', 'jour_feries_vacances', 'reference', 'annee_formation_id'])
            ->map(static fn ($sessionFormation) => [
                'id' => $sessionFormation->id,
                'ordre' => $sessionFormation->ordre,
                'titre' => $sessionFormation->titre,
                'code' => $sessionFormation->code,
                'thematique' => $sessionFormation->thematique,
                'objectifs_pedagogique' => $sessionFormation->objectifs_pedagogique,
                'titre_prototype' => $sessionFormation->titre_prototype,
                'description_prototype' => $sessionFormation->description_prototype,
                'contraintes_prototype' => $sessionFormation->contraintes_prototype,
                'titre_projet' => $sessionFormation->titre_projet,
                'description_projet' => $sessionFormation->description_projet,
                'contraintes_projet' => $sessionFormation->contraintes_projet,
                'remarques' => $sessionFormation->remarques,
                'jour_feries_vacances' => $sessionFormation->jour_feries_vacances,
                'reference' => $sessionFormation->reference,
                'date_debut' => $sessionFormation->date_debut
                    ? Carbon::parse($sessionFormation->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $sessionFormation->date_fin
                    ? Carbon::parse($sessionFormation->date_fin)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'affectationProjets_count' => $affectationProjetsCount,
            'affectationProjets_preview' => $affectationProjetsPreview,
            'bordereauxOfficiels_count' => $bordereauxOfficielsCount,
            'bordereauxOfficiels_preview' => $bordereauxOfficielsPreview,
            'groupes_count' => $groupesCount,
            'groupes_preview' => $groupesPreview,
            'emploiTemps_count' => $emploiTempsCount,
            'emploiTemps_preview' => $emploiTempsPreview,
            'sessionFormations_count' => $sessionFormationsCount,
            'sessionFormations_preview' => $sessionFormationsPreview,
        ];
    }
}
