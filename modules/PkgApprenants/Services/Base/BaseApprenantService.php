<?php
// Gapp v3



namespace Modules\PkgApprenants\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;

/**
 * Service de base généré par Gapp pour l'entité Apprenant.
 *
 * @gapp-version V3
 */
class BaseApprenantService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Apprenant.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'nom',
        'nom_arab',
        'prenom',
        'prenom_arab',
        'profile_image',
        'cin',
        'date_naissance',
        'sexe',
        'nationalite_id',
        'lieu_naissance',
        'diplome',
        'adresse',
        'niveaux_scolaire_id',
        'tele_num',
        'user_id',
        'reference',
        'matricule',
        'date_inscription',
        'actif',
    ];

    protected array $index_with_relations = ['nationalite', 'niveauxScolaire', 'user', 'equipeProjets', 'sousGroupes', 'groupes'];
    protected array $manyToManyFields = ['equipeProjets', 'sousGroupes', 'groupes'];
    protected array $booleanFields = ['actif'];
    protected array $dateTimeFields = ['date_naissance', 'date_inscription'];
    protected array $manyToOneMeta = ['nationalite' => 'code', 'niveauxScolaire' => 'code', 'user' => 'name'];
    protected array $manyToManyMeta = ['equipeProjets' => 'nom', 'sousGroupes' => 'nom', 'groupes' => 'code'];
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
     * Constructeur de BaseApprenantService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Apprenant());
        $this->title = __('PkgApprenants::apprenant.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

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

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgApprenants::apprenant.actif')),
            'field' => 'actif',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Apprenant $apprenant, int $limit = 10): array
    {
        $realisationProjetsCount = $apprenant->realisationProjets()->toBase()->count();
        $realisationProjetsPreview = $apprenant->realisationProjets()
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

        $realisationCompetencesCount = $apprenant->realisationCompetences()->toBase()->count();
        $realisationCompetencesPreview = $apprenant->realisationCompetences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'competence_id', 'realisation_module_id', 'apprenant_id', 'progression_cache', 'note_cache', 'etat_realisation_competence_id', 'bareme_cache', 'bareme_non_evalue_cache', 'dernier_update', 'commentaire_formateur', 'date_debut', 'date_fin', 'reference', 'progression_ideal_cache', 'taux_rythme_cache', 'pourcentage_non_valide_cache'])
            ->map(static fn ($realisationCompetence) => [
                'id' => $realisationCompetence->id,
                'progression_cache' => $realisationCompetence->progression_cache,
                'note_cache' => $realisationCompetence->note_cache,
                'bareme_cache' => $realisationCompetence->bareme_cache,
                'bareme_non_evalue_cache' => $realisationCompetence->bareme_non_evalue_cache,
                'commentaire_formateur' => $realisationCompetence->commentaire_formateur,
                'reference' => $realisationCompetence->reference,
                'progression_ideal_cache' => $realisationCompetence->progression_ideal_cache,
                'taux_rythme_cache' => $realisationCompetence->taux_rythme_cache,
                'pourcentage_non_valide_cache' => $realisationCompetence->pourcentage_non_valide_cache,
                'dernier_update' => $realisationCompetence->dernier_update
                    ? Carbon::parse($realisationCompetence->dernier_update)->format('Y-m-d H:i')
                    : null,
                'date_debut' => $realisationCompetence->date_debut
                    ? Carbon::parse($realisationCompetence->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationCompetence->date_fin
                    ? Carbon::parse($realisationCompetence->date_fin)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $realisationMicroCompetencesCount = $apprenant->realisationMicroCompetences()->toBase()->count();
        $realisationMicroCompetencesPreview = $apprenant->realisationMicroCompetences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'micro_competence_id', 'apprenant_id', 'progression_cache', 'note_cache', 'etat_realisation_micro_competence_id', 'bareme_cache', 'bareme_non_evalue_cache', 'commentaire_formateur', 'date_debut', 'date_fin', 'dernier_update', 'realisation_competence_id', 'reference', 'lien_livrable', 'progression_ideal_cache', 'taux_rythme_cache', 'pourcentage_non_valide_cache'])
            ->map(static fn ($realisationMicroCompetence) => [
                'id' => $realisationMicroCompetence->id,
                'progression_cache' => $realisationMicroCompetence->progression_cache,
                'note_cache' => $realisationMicroCompetence->note_cache,
                'bareme_cache' => $realisationMicroCompetence->bareme_cache,
                'bareme_non_evalue_cache' => $realisationMicroCompetence->bareme_non_evalue_cache,
                'commentaire_formateur' => $realisationMicroCompetence->commentaire_formateur,
                'reference' => $realisationMicroCompetence->reference,
                'lien_livrable' => $realisationMicroCompetence->lien_livrable,
                'progression_ideal_cache' => $realisationMicroCompetence->progression_ideal_cache,
                'taux_rythme_cache' => $realisationMicroCompetence->taux_rythme_cache,
                'pourcentage_non_valide_cache' => $realisationMicroCompetence->pourcentage_non_valide_cache,
                'date_debut' => $realisationMicroCompetence->date_debut
                    ? Carbon::parse($realisationMicroCompetence->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationMicroCompetence->date_fin
                    ? Carbon::parse($realisationMicroCompetence->date_fin)->format('Y-m-d H:i')
                    : null,
                'dernier_update' => $realisationMicroCompetence->dernier_update
                    ? Carbon::parse($realisationMicroCompetence->dernier_update)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $presencesCount = $apprenant->presences()->toBase()->count();
        $presencesPreview = $apprenant->presences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'seance_formation_id', 'apprenant_id', 'confirme_apprenant_at', 'est_present', 'remarque'])
            ->map(static fn ($presence) => [
                'id' => $presence->id,
                'reference' => $presence->reference,
                'remarque' => $presence->remarque,
                'est_present' => (bool) $presence->est_present,
                'confirme_apprenant_at' => $presence->confirme_apprenant_at
                    ? Carbon::parse($presence->confirme_apprenant_at)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $realisationModulesCount = $apprenant->realisationModules()->toBase()->count();
        $realisationModulesPreview = $apprenant->realisationModules()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'module_id', 'apprenant_id', 'progression_cache', 'etat_realisation_module_id', 'note_cache', 'bareme_cache', 'dernier_update', 'bareme_non_evalue_cache', 'commentaire_formateur', 'date_debut', 'note_cc_officielle', 'date_fin', 'note_efm_officielle', 'statut_docimologique', 'reference', 'progression_ideal_cache', 'taux_rythme_cache', 'pourcentage_non_valide_cache'])
            ->map(static fn ($realisationModule) => [
                'id' => $realisationModule->id,
                'progression_cache' => $realisationModule->progression_cache,
                'note_cache' => $realisationModule->note_cache,
                'bareme_cache' => $realisationModule->bareme_cache,
                'bareme_non_evalue_cache' => $realisationModule->bareme_non_evalue_cache,
                'commentaire_formateur' => $realisationModule->commentaire_formateur,
                'note_cc_officielle' => $realisationModule->note_cc_officielle,
                'note_efm_officielle' => $realisationModule->note_efm_officielle,
                'statut_docimologique' => $realisationModule->statut_docimologique,
                'reference' => $realisationModule->reference,
                'progression_ideal_cache' => $realisationModule->progression_ideal_cache,
                'taux_rythme_cache' => $realisationModule->taux_rythme_cache,
                'pourcentage_non_valide_cache' => $realisationModule->pourcentage_non_valide_cache,
                'dernier_update' => $realisationModule->dernier_update
                    ? Carbon::parse($realisationModule->dernier_update)->format('Y-m-d H:i')
                    : null,
                'date_debut' => $realisationModule->date_debut
                    ? Carbon::parse($realisationModule->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationModule->date_fin
                    ? Carbon::parse($realisationModule->date_fin)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $realisationQcmsCount = $apprenant->realisationQcms()->toBase()->count();
        $realisationQcmsPreview = $apprenant->realisationQcms()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'affectation_qcm_projet_id', 'qcm_id', 'apprenant_id', 'etat_realisation_qcm_id', 'date_debut', 'date_fin', 'date_soumission', 'date_validation', 'note_obtenu', 'statut'])
            ->map(static fn ($realisationQcm) => [
                'id' => $realisationQcm->id,
                'reference' => $realisationQcm->reference,
                'note_obtenu' => $realisationQcm->note_obtenu,
                'statut' => $realisationQcm->statut,
                'date_debut' => $realisationQcm->date_debut
                    ? Carbon::parse($realisationQcm->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationQcm->date_fin
                    ? Carbon::parse($realisationQcm->date_fin)->format('Y-m-d H:i')
                    : null,
                'date_soumission' => $realisationQcm->date_soumission
                    ? Carbon::parse($realisationQcm->date_soumission)->format('Y-m-d H:i')
                    : null,
                'date_validation' => $realisationQcm->date_validation
                    ? Carbon::parse($realisationQcm->date_validation)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'realisationProjets_count' => $realisationProjetsCount,
            'realisationProjets_preview' => $realisationProjetsPreview,
            'realisationCompetences_count' => $realisationCompetencesCount,
            'realisationCompetences_preview' => $realisationCompetencesPreview,
            'realisationMicroCompetences_count' => $realisationMicroCompetencesCount,
            'realisationMicroCompetences_preview' => $realisationMicroCompetencesPreview,
            'presences_count' => $presencesCount,
            'presences_preview' => $presencesPreview,
            'realisationModules_count' => $realisationModulesCount,
            'realisationModules_preview' => $realisationModulesPreview,
            'realisationQcms_count' => $realisationQcmsCount,
            'realisationQcms_preview' => $realisationQcmsPreview,
        ];
    }

    public function initPassword(int $apprenantId)
    {
        $apprenant = $this->find($apprenantId);
        if (!$apprenant) {
            return false;
        }
        $value = $apprenant->save();
        $this->pushServiceMessage('info', 'Traitement', 'Résultat du traitement');
        return $value;
    }
}
