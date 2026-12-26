<?php
// Gapp v3



namespace Modules\PkgQcm\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgQcm\Models\AffectationQcmProjet;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Models\Qcm;
use Modules\PkgQcm\Models\RealisationQcm;
use Modules\PkgQcm\Services\AffectationQcmProjetService;
use Modules\PkgQcm\Services\EtatRealisationQcmService;
use Modules\PkgQcm\Services\QcmService;

/**
 * Service de base généré par Gapp pour l'entité RealisationQcm.
 *
 * @gapp-version V3
 */
class BaseRealisationQcmService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour RealisationQcm.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'affectation_qcm_projet_id',
        'qcm_id',
        'apprenant_id',
        'etat_realisation_qcm_id',
        'date_debut',
        'date_fin',
        'date_soumission',
        'date_validation',
        'note_obtenu',
        'statut',
    ];

    protected array $index_with_relations = ['affectationQcmProjet', 'qcm', 'apprenant', 'etatRealisationQcm.sysColor'];
    protected array $dateTimeFields = ['date_debut', 'date_fin', 'date_soumission', 'date_validation'];
    protected array $manyToOneMeta = ['affectationQcmProjet' => 'id', 'qcm' => 'titre', 'apprenant' => 'nom', 'etatRealisationQcm' => 'titre'];
    protected string $labelAttribute = 'id';
    protected array $readOnlyFields = ['date_debut'];

    protected array $inlineEditableFields = [
        'affectation_qcm_projet_id',
        'qcm_id',
        'apprenant_id',
        'etat_realisation_qcm_id',
        'note_obtenu',
    ];

    protected array $inlineFieldTypes = [
        'affectation_qcm_projet_id' => 'select',
        'qcm_id' => 'select',
        'apprenant_id' => 'select',
        'etat_realisation_qcm_id' => 'select',
        'note_obtenu' => 'number',
    ];

    /**
     * Constructeur de BaseRealisationQcmService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new RealisationQcm());
        $this->title = __('PkgQcm::realisationQcm.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'affectation_qcm_projet_id' => ['admin'],
            'qcm_id' => ['admin'],
            'apprenant_id' => ['admin'],
            'date_debut' => ['admin'],
            'date_fin' => ['admin'],
            'date_soumission' => ['admin'],
            'date_validation' => ['admin'],
            'note_obtenu' => ['admin'],
        ];
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $affectationQcmProjetService = new AffectationQcmProjetService();
        $affectationQcmProjetIds = $this->getAvailableFilterValues('affectation_qcm_projet_id');
        $affectationQcmProjets = $affectationQcmProjetService->getByIds($affectationQcmProjetIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgQcm::affectationQcmProjet.plural'),
            'affectation_qcm_projet_id',
            AffectationQcmProjet::class,
            'id',
            $affectationQcmProjets
        );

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

        if (!$this->shouldScopeByOwnership()) {
            $apprenantService = new ApprenantService();
            $apprenantIds = $this->getAvailableFilterValues('apprenant_id');
            $apprenants = $apprenantService->getByIds($apprenantIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgApprenants::apprenant.plural'),
                'apprenant_id',
                Apprenant::class,
                'nom',
                $apprenants
            );
        }

        $etatRealisationQcmService = new EtatRealisationQcmService();
        $etatRealisationQcmIds = $this->getAvailableFilterValues('etat_realisation_qcm_id');
        $etatRealisationQcms = $etatRealisationQcmService->getByIds($etatRealisationQcmIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgQcm::etatRealisationQcm.plural'),
            'etat_realisation_qcm_id',
            EtatRealisationQcm::class,
            'titre',
            $etatRealisationQcms
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(RealisationQcm $realisationQcm, int $limit = 10): array
    {
        $reponseQcmsCount = $realisationQcm->reponseQcms()->toBase()->count();
        $reponseQcmsPreview = $realisationQcm->reponseQcms()
            ->with(['propositionReponses:id,libelle', 'realisationUaPrototypes:id,id'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'realisation_qcm_id', 'question_id', 'date_reponse'])
            ->map(static fn ($reponseQcm) => [
                'id' => $reponseQcm->id,
                'reference' => $reponseQcm->reference,
                'date_reponse' => $reponseQcm->date_reponse
                    ? Carbon::parse($reponseQcm->date_reponse)->format('Y-m-d H:i')
                    : null,
                'propositionReponses' => $reponseQcm->propositionReponses->pluck('libelle')->values()->all(),
                'realisationUaPrototypes' => $reponseQcm->realisationUaPrototypes->pluck('id')->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'reponseQcms_count' => $reponseQcmsCount,
            'reponseQcms_preview' => $reponseQcmsPreview,
        ];
    }

    public function initQcm(int $realisationQcmId)
    {
        $realisationQcm = $this->find($realisationQcmId);
        if (!$realisationQcm) {
            return false;
        }
        $value = $realisationQcm->save();
        $this->pushServiceMessage('info', 'Traitement', 'Résultat du traitement');
        return $value;
    }
}
