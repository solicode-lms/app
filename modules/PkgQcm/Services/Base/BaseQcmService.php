<?php
// Gapp v3



namespace Modules\PkgQcm\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgQcm\Models\Qcm;

/**
 * Service de base généré par Gapp pour l'entité Qcm.
 *
 * @gapp-version V3
 */
class BaseQcmService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Qcm.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'titre',
        'description',
        'duree_minutes',
        'is_duree_limitee',
        'is_publie',
        'formateur_id',
    ];

    protected array $index_with_relations = ['formateur'];
    protected array $booleanFields = ['is_duree_limitee', 'is_publie'];
    protected array $manyToOneMeta = ['formateur' => 'nom'];
    protected string $labelAttribute = 'titre';

    protected array $inlineEditableFields = [
        'titre',
        'is_publie',
    ];

    protected array $inlineFieldTypes = [
        'titre' => 'string',
        'is_publie' => 'boolean',
    ];

    /**
     * Constructeur de BaseQcmService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Qcm());
        $this->title = __('PkgQcm::qcm.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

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
    public function getRelationsSummary(Qcm $qcm, int $limit = 10): array
    {
        $affectationQcmProjetsCount = $qcm->affectationQcmProjets()->toBase()->count();
        $affectationQcmProjetsPreview = $qcm->affectationQcmProjets()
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

        $questionsCount = $qcm->questions()->toBase()->count();
        $questionsPreview = $qcm->questions()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'enonce', 'explication', 'type', 'is_actif', 'bareme', 'qcm_id', 'unite_apprentissage_id', 'reference'])
            ->map(static fn ($question) => [
                'id' => $question->id,
                'ordre' => $question->ordre,
                'enonce' => $question->enonce,
                'explication' => $question->explication,
                'type' => $question->type,
                'bareme' => $question->bareme,
                'reference' => $question->reference,
                'is_actif' => (bool) $question->is_actif,
            ])
            ->values()
            ->all();

        $realisationQcmsCount = $qcm->realisationQcms()->toBase()->count();
        $realisationQcmsPreview = $qcm->realisationQcms()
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
            'affectationQcmProjets_count' => $affectationQcmProjetsCount,
            'affectationQcmProjets_preview' => $affectationQcmProjetsPreview,
            'questions_count' => $questionsCount,
            'questions_preview' => $questionsPreview,
            'realisationQcms_count' => $realisationQcmsCount,
            'realisationQcms_preview' => $realisationQcmsPreview,
        ];
    }
}
