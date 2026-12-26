<?php
// Gapp v3



namespace Modules\PkgApprentissage\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprentissage\Models\EtatRealisationUa;
use Modules\PkgApprentissage\Models\RealisationMicroCompetence;
use Modules\PkgApprentissage\Models\RealisationUa;
use Modules\PkgApprentissage\Services\EtatRealisationUaService;
use Modules\PkgApprentissage\Services\RealisationMicroCompetenceService;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCompetences\Services\UniteApprentissageService;

/**
 * Service de base généré par Gapp pour l'entité RealisationUa.
 *
 * @gapp-version V3
 */
class BaseRealisationUaService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour RealisationUa.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'unite_apprentissage_id',
        'realisation_micro_competence_id',
        'etat_realisation_ua_id',
        'progression_cache',
        'note_cache',
        'bareme_cache',
        'bareme_non_evalue_cache',
        'note_cc_cache',
        'date_debut',
        'bareme_cc_cache',
        'date_fin',
        'dernier_update',
        'commentaire_formateur',
        'reference',
        'progression_ideal_cache',
        'pourcentage_non_valide_cache',
        'taux_rythme_cache',
    ];

    protected array $index_with_relations = ['uniteApprentissage', 'realisationMicroCompetence', 'etatRealisationUa.sysColor'];
    protected array $dateTimeFields = ['date_debut', 'date_fin', 'dernier_update'];
    protected array $manyToOneMeta = ['uniteApprentissage' => 'code', 'realisationMicroCompetence' => 'id', 'etatRealisationUa' => 'nom'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'unite_apprentissage_id',
        'etat_realisation_ua_id',
        'progression_cache',
        'note_cache',
        'note_cc_cache',
    ];

    protected array $inlineFieldTypes = [
        'unite_apprentissage_id' => 'select',
        'etat_realisation_ua_id' => 'select',
        'progression_cache' => 'number',
        'note_cache' => 'number',
        'note_cc_cache' => 'number',
    ];

    /**
     * Constructeur de BaseRealisationUaService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new RealisationUa());
        $this->title = __('PkgApprentissage::realisationUa.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $uniteApprentissageService = new UniteApprentissageService();
        $uniteApprentissageIds = $this->getAvailableFilterValues('unite_apprentissage_id');
        $uniteApprentissages = $uniteApprentissageService->getByIds($uniteApprentissageIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::uniteApprentissage.plural'),
            'unite_apprentissage_id',
            UniteApprentissage::class,
            'code',
            $uniteApprentissages
        );

        $realisationMicroCompetenceService = new RealisationMicroCompetenceService();
        $realisationMicroCompetenceIds = $this->getAvailableFilterValues('realisation_micro_competence_id');
        $realisationMicroCompetences = $realisationMicroCompetenceService->getByIds($realisationMicroCompetenceIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprentissage::realisationMicroCompetence.plural'),
            'realisation_micro_competence_id',
            RealisationMicroCompetence::class,
            'id',
            $realisationMicroCompetences
        );

        $etatRealisationUaService = new EtatRealisationUaService();
        $etatRealisationUaIds = $this->getAvailableFilterValues('etat_realisation_ua_id');
        $etatRealisationUas = $etatRealisationUaService->getByIds($etatRealisationUaIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprentissage::etatRealisationUa.plural'),
            'etat_realisation_ua_id',
            EtatRealisationUa::class,
            'nom',
            $etatRealisationUas
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(RealisationUa $realisationUa, int $limit = 10): array
    {
        $realisationChapitresCount = $realisationUa->realisationChapitres()->toBase()->count();
        $realisationChapitresPreview = $realisationUa->realisationChapitres()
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

        $realisationUaPrototypesCount = $realisationUa->realisationUaPrototypes()->toBase()->count();
        $realisationUaPrototypesPreview = $realisationUa->realisationUaPrototypes()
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

        $realisationUaProjetsCount = $realisationUa->realisationUaProjets()->toBase()->count();
        $realisationUaProjetsPreview = $realisationUa->realisationUaProjets()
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

        return [
            'realisationChapitres_count' => $realisationChapitresCount,
            'realisationChapitres_preview' => $realisationChapitresPreview,
            'realisationUaPrototypes_count' => $realisationUaPrototypesCount,
            'realisationUaPrototypes_preview' => $realisationUaPrototypesPreview,
            'realisationUaProjets_count' => $realisationUaProjetsCount,
            'realisationUaProjets_preview' => $realisationUaProjetsPreview,
        ];
    }
}
