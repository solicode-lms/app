<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Service de base généré par Gapp pour l'entité RealisationTache.
 *
 * @gapp-version V3
 */
class BaseRealisationTacheService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour RealisationTache.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'dateDebut',
        'dateFin',
        'is_parallel_allowed',
        'reference',
        'realisation_projet_id',
        'tache_id',
        'etat_realisation_tache_id',
        'note',
        'is_live_coding',
        'cache_nombre_revisions',
        'is_rattrapage',
        'cache_date_entree_file',
        'remarques_formateur',
        'remarque_evaluateur',
        'cache_date_debut_live_coding',
        'remarques_apprenant',
        'cache_delai_attente_minutes',
        'cache_session_live_coding_id',
        'tache_affectation_id',
    ];

    protected array $index_with_relations = ['realisationProjet', 'tache', 'etatRealisationTache', 'tacheAffectation'];
    protected array $booleanFields = ['is_parallel_allowed', 'is_live_coding', 'is_rattrapage'];
    protected array $dateTimeFields = ['dateDebut', 'dateFin', 'cache_date_entree_file', 'cache_date_debut_live_coding'];
    protected array $manyToOneMeta = ['realisationProjet' => 'id', 'tache' => 'titre', 'etatRealisationTache' => 'nom', 'tacheAffectation' => 'id'];
    protected string $labelAttribute = 'id';
    protected array $readOnlyFields = ['tache_id'];

    protected array $inlineEditableFields = [
        'etat_realisation_tache_id',
    ];

    protected array $inlineFieldTypes = [
        'etat_realisation_tache_id' => 'select',
    ];

    /**
     * Constructeur de BaseRealisationTacheService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new RealisationTache());
        $this->title = __('PkgRealisationTache::realisationTache.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'dateDebut' => ['admin'],
            'dateFin' => ['admin'],
            'realisation_projet_id' => ['admin'],
            'tache_id' => ['admin'],
            'etat_realisation_tache_id' => ['apprenant', 'formateur', 'admin'],
            'note' => ['formateur', 'evaluateur'],
            'is_live_coding' => ['formateur', 'admin'],
            'is_rattrapage' => ['formateur', 'admin-formateur', 'responsable-formation', 'root'],
            'remarques_formateur' => ['formateur'],
            'remarque_evaluateur' => ['evaluateur'],
            'remarques_apprenant' => ['apprenant', 'formateur', 'admin'],
            'tache_affectation_id' => ['root'],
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

        $etatRealisationTacheService = new EtatRealisationTacheService();
        $etatRealisationTacheIds = $this->getAvailableFilterValues('etat_realisation_tache_id');
        $etatRealisationTaches = $etatRealisationTacheService->getByIds($etatRealisationTacheIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationTache::etatRealisationTache.plural'),
            'etat_realisation_tache_id',
            EtatRealisationTache::class,
            'nom',
            $etatRealisationTaches
        );

        $tacheAffectationService = new TacheAffectationService();
        $tacheAffectationIds = $this->getAvailableFilterValues('tache_affectation_id');
        $tacheAffectations = $tacheAffectationService->getByIds($tacheAffectationIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationTache::tacheAffectation.plural'),
            'tache_affectation_id',
            TacheAffectation::class,
            'id',
            $tacheAffectations
        );
    }

    /**
     * Retourne les types de vues supportés par l'écran index V3.
     *
     * @return array<int, array{type: string, label: string, icon: string}>
     */
    public function getViewTypes(): array
    {
        return [
            [
                'type' => 'table',
                'label' => 'Vue Tableau',
                'icon' => 'fas fa-table',
            ],
            [
                'type' => 'kanban',
                'label' => 'Vue Kanban',
                'icon' => 'fas fa-columns',
            ],
            [
                'type' => 'table-evaluation',
                'label' => 'Vue Évaluation',
                'icon' => 'fas fa-clipboard-check',
            ],
        ];
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(RealisationTache $realisationTache, int $limit = 10): array
    {
        $evaluationRealisationTachesCount = $realisationTache->evaluationRealisationTaches()->toBase()->count();
        $evaluationRealisationTachesPreview = $realisationTache->evaluationRealisationTaches()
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

        $historiqueRealisationTachesCount = $realisationTache->historiqueRealisationTaches()->toBase()->count();
        $historiqueRealisationTachesPreview = $realisationTache->historiqueRealisationTaches()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'changement', 'dateModification', 'realisation_tache_id', 'user_id', 'reference', 'isFeedback'])
            ->map(static fn ($historiqueRealisationTache) => [
                'id' => $historiqueRealisationTache->id,
                'changement' => $historiqueRealisationTache->changement,
                'reference' => $historiqueRealisationTache->reference,
                'isFeedback' => (bool) $historiqueRealisationTache->isFeedback,
                'dateModification' => $historiqueRealisationTache->dateModification
                    ? Carbon::parse($historiqueRealisationTache->dateModification)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $realisationChapitresCount = $realisationTache->realisationChapitres()->toBase()->count();
        $realisationChapitresPreview = $realisationTache->realisationChapitres()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'chapitre_id', 'etat_realisation_chapitre_id', 'date_debut', 'date_fin', 'dernier_update', 'realisation_ua_id', 'realisation_tache_id', 'commentaire_formateur', 'reference'])
            ->map(static fn ($realisationChapitre) => [
                'id' => $realisationChapitre->id,
                'commentaire_formateur' => $realisationChapitre->commentaire_formateur,
                'reference' => $realisationChapitre->reference,
                'date_debut' => $realisationChapitre->date_debut
                    ? Carbon::parse($realisationChapitre->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationChapitre->date_fin
                    ? Carbon::parse($realisationChapitre->date_fin)->format('Y-m-d H:i')
                    : null,
                'dernier_update' => $realisationChapitre->dernier_update
                    ? Carbon::parse($realisationChapitre->dernier_update)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $realisationUaProjetsCount = $realisationTache->realisationUaProjets()->toBase()->count();
        $realisationUaProjetsPreview = $realisationTache->realisationUaProjets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'realisation_tache_id', 'realisation_ua_id', 'note', 'bareme', 'remarque_formateur', 'date_debut', 'date_fin', 'reference'])
            ->map(static fn ($realisationUaProjet) => [
                'id' => $realisationUaProjet->id,
                'note' => $realisationUaProjet->note,
                'bareme' => $realisationUaProjet->bareme,
                'remarque_formateur' => $realisationUaProjet->remarque_formateur,
                'reference' => $realisationUaProjet->reference,
                'date_debut' => $realisationUaProjet->date_debut
                    ? Carbon::parse($realisationUaProjet->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationUaProjet->date_fin
                    ? Carbon::parse($realisationUaProjet->date_fin)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $realisationUaPrototypesCount = $realisationTache->realisationUaPrototypes()->toBase()->count();
        $realisationUaPrototypesPreview = $realisationTache->realisationUaPrototypes()
            ->with(['reponseQcms:id,id'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'realisation_tache_id', 'realisation_ua_id', 'bareme', 'note', 'remarque_formateur', 'date_debut', 'date_fin', 'reference', 'note_qcm', 'barem_qcm'])
            ->map(static fn ($realisationUaPrototype) => [
                'id' => $realisationUaPrototype->id,
                'bareme' => $realisationUaPrototype->bareme,
                'note' => $realisationUaPrototype->note,
                'remarque_formateur' => $realisationUaPrototype->remarque_formateur,
                'reference' => $realisationUaPrototype->reference,
                'note_qcm' => $realisationUaPrototype->note_qcm,
                'barem_qcm' => $realisationUaPrototype->barem_qcm,
                'date_debut' => $realisationUaPrototype->date_debut
                    ? Carbon::parse($realisationUaPrototype->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationUaPrototype->date_fin
                    ? Carbon::parse($realisationUaPrototype->date_fin)->format('Y-m-d H:i')
                    : null,
                'reponseQcms' => $realisationUaPrototype->reponseQcms->pluck('id')->values()->all(),
            ])
            ->values()
            ->all();

        $liveCodingsCount = $realisationTache->liveCodings()->toBase()->count();
        $liveCodingsPreview = $realisationTache->liveCodings()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'realisation_tache_id', 'tentative', 'est_valide', 'date_passage', 'commentaire'])
            ->map(static fn ($liveCoding) => [
                'id' => $liveCoding->id,
                'reference' => $liveCoding->reference,
                'tentative' => $liveCoding->tentative,
                'commentaire' => $liveCoding->commentaire,
                'est_valide' => (bool) $liveCoding->est_valide,
                'date_passage' => $liveCoding->date_passage
                    ? Carbon::parse($liveCoding->date_passage)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $presenceTacheAbsencesCount = $realisationTache->presenceTacheAbsences()->toBase()->count();
        $presenceTacheAbsencesPreview = $realisationTache->presenceTacheAbsences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'presence_id', 'realisation_tache_id', 'ancien_etat_realisation_tache_id'])
            ->map(static fn ($presenceTacheAbsence) => [
                'id' => $presenceTacheAbsence->id,
                'reference' => $presenceTacheAbsence->reference,
            ])
            ->values()
            ->all();

        $revisionTachesCount = $realisationTache->revisionTaches()->toBase()->count();
        $revisionTachesPreview = $realisationTache->revisionTaches()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'realisation_tache_id', 'tentative', 'date_demande', 'message_formateur', 'date_soumission', 'date_validation', 'est_valide'])
            ->map(static fn ($revisionTache) => [
                'id' => $revisionTache->id,
                'reference' => $revisionTache->reference,
                'tentative' => $revisionTache->tentative,
                'message_formateur' => $revisionTache->message_formateur,
                'est_valide' => (bool) $revisionTache->est_valide,
                'date_demande' => $revisionTache->date_demande
                    ? Carbon::parse($revisionTache->date_demande)->format('Y-m-d H:i')
                    : null,
                'date_soumission' => $revisionTache->date_soumission
                    ? Carbon::parse($revisionTache->date_soumission)->format('Y-m-d H:i')
                    : null,
                'date_validation' => $revisionTache->date_validation
                    ? Carbon::parse($revisionTache->date_validation)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $suiviAccompagnementsCount = $realisationTache->suiviAccompagnements()->toBase()->count();
        $suiviAccompagnementsPreview = $realisationTache->suiviAccompagnements()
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
            'evaluationRealisationTaches_count' => $evaluationRealisationTachesCount,
            'evaluationRealisationTaches_preview' => $evaluationRealisationTachesPreview,
            'historiqueRealisationTaches_count' => $historiqueRealisationTachesCount,
            'historiqueRealisationTaches_preview' => $historiqueRealisationTachesPreview,
            'realisationChapitres_count' => $realisationChapitresCount,
            'realisationChapitres_preview' => $realisationChapitresPreview,
            'realisationUaProjets_count' => $realisationUaProjetsCount,
            'realisationUaProjets_preview' => $realisationUaProjetsPreview,
            'realisationUaPrototypes_count' => $realisationUaPrototypesCount,
            'realisationUaPrototypes_preview' => $realisationUaPrototypesPreview,
            'liveCodings_count' => $liveCodingsCount,
            'liveCodings_preview' => $liveCodingsPreview,
            'presenceTacheAbsences_count' => $presenceTacheAbsencesCount,
            'presenceTacheAbsences_preview' => $presenceTacheAbsencesPreview,
            'revisionTaches_count' => $revisionTachesCount,
            'revisionTaches_preview' => $revisionTachesPreview,
            'suiviAccompagnements_count' => $suiviAccompagnementsCount,
            'suiviAccompagnements_preview' => $suiviAccompagnementsPreview,
        ];
    }
}
