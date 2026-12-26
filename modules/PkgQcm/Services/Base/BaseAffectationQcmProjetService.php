<?php
// Gapp v3



namespace Modules\PkgQcm\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgQcm\Models\AffectationQcmProjet;
use Modules\PkgQcm\Models\Qcm;
use Modules\PkgQcm\Services\QcmService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;

/**
 * Service de base généré par Gapp pour l'entité AffectationQcmProjet.
 *
 * @gapp-version V3
 */
class BaseAffectationQcmProjetService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour AffectationQcmProjet.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'qcm_id',
        'affectation_projet_id',
        'date_affectation',
        'saise_automatique_note_qcm',
    ];

    protected array $index_with_relations = ['qcm', 'affectationProjet'];
    protected array $booleanFields = ['saise_automatique_note_qcm'];
    protected array $dateTimeFields = ['date_affectation'];
    protected array $manyToOneMeta = ['qcm' => 'titre', 'affectationProjet' => 'id'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'qcm_id',
        'affectation_projet_id',
    ];

    protected array $inlineFieldTypes = [
        'qcm_id' => 'select',
        'affectation_projet_id' => 'select',
    ];

    /**
     * Constructeur de BaseAffectationQcmProjetService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new AffectationQcmProjet());
        $this->title = __('PkgQcm::affectationQcmProjet.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        if (!$this->shouldScopeByOwnership()) {
            $qcmService = new QcmService();
            $qcmIds = $this->getAvailableFilterValues('qcm_id');
            $qcms = $qcmService->getByIds($qcmIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgQcm::qcm.plural'),
                'qcm_id',
                Qcm::class,
                'titre',
                $qcms
            );
        }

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
    public function getRelationsSummary(AffectationQcmProjet $affectationQcmProjet, int $limit = 10): array
    {
        $realisationQcmsCount = $affectationQcmProjet->realisationQcms()->toBase()->count();
        $realisationQcmsPreview = $affectationQcmProjet->realisationQcms()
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
            'realisationQcms_count' => $realisationQcmsCount,
            'realisationQcms_preview' => $realisationQcmsPreview,
        ];
    }
}
