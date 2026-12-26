<?php
// Gapp v3



namespace Modules\PkgQcm\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprentissage\Services\RealisationUaPrototypeService;
use Modules\PkgQcm\App\Exports\RealisationQcmExport;
use Modules\PkgQcm\App\Imports\RealisationQcmImport;
use Modules\PkgQcm\App\Requests\RealisationQcmRequest;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Services\AffectationQcmProjetService;
use Modules\PkgQcm\Services\EtatRealisationQcmService;
use Modules\PkgQcm\Services\PropositionReponseService;
use Modules\PkgQcm\Services\QcmService;
use Modules\PkgQcm\Services\QuestionService;
use Modules\PkgQcm\Services\RealisationQcmService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationQcm.
 *
 * @gapp-version V3
 */
class BaseRealisationQcmController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'realisationQcm';
    protected string $viewPrefix = 'PkgQcm::realisationQcm';
    protected string $routePrefix = 'realisationQcms';
    protected string $bulkIdsKey = 'realisationQcm_ids';
    protected string $formRequestClass = RealisationQcmRequest::class;
    protected string $singularTranslationKey = 'PkgQcm::realisationQcm.singular';
    protected string $pluralTranslationKey = 'PkgQcm::realisationQcm.plural';

    protected array $filterableFields = ['affectation_qcm_projet_id', 'qcm_id', 'apprenant_id', 'etat_realisation_qcm_id'];
    protected array $nullableFields = ['affectation_qcm_projet_id', 'qcm_id', 'etat_realisation_qcm_id', 'date_debut', 'date_fin', 'date_soumission', 'date_validation', 'note_obtenu'];
    protected array $defaultFormValues = [
        'affectation_qcm_projet_id' => '',
        'qcm_id' => '',
        'apprenant_id' => '',
        'etat_realisation_qcm_id' => '',
        'date_debut' => '',
        'date_fin' => '',
        'date_soumission' => '',
        'date_validation' => '',
        'note_obtenu' => '',
    ];

    protected ?string $exportClass = RealisationQcmExport::class;
    protected ?string $importClass = RealisationQcmImport::class;

    protected RealisationQcmService $realisationQcmService;
    protected AffectationQcmProjetService $affectationQcmProjetService;
    protected QcmService $qcmService;
    protected ApprenantService $apprenantService;
    protected EtatRealisationQcmService $etatRealisationQcmService;
    protected QuestionService $questionService;
    protected PropositionReponseService $propositionReponseService;
    protected RealisationUaPrototypeService $realisationUaPrototypeService;

    /**
     * Initialise les services nécessaires à l'entité RealisationQcm et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationQcmService $realisationQcmService,
        AffectationQcmProjetService $affectationQcmProjetService,
        QcmService $qcmService,
        ApprenantService $apprenantService,
        EtatRealisationQcmService $etatRealisationQcmService,
        QuestionService $questionService,
        PropositionReponseService $propositionReponseService,
        RealisationUaPrototypeService $realisationUaPrototypeService
    ) {
        parent::__construct();
        $this->service = $realisationQcmService;
        $this->realisationQcmService = $realisationQcmService;
        $this->affectationQcmProjetService = $affectationQcmProjetService;
        $this->qcmService = $qcmService;
        $this->apprenantService = $apprenantService;
        $this->etatRealisationQcmService = $etatRealisationQcmService;
        $this->questionService = $questionService;
        $this->propositionReponseService = $propositionReponseService;
        $this->realisationUaPrototypeService = $realisationUaPrototypeService;
    }

    /**
     * Crée un(e) realisationQcm validé(e) par `RealisationQcmRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationQcmRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationQcm validé(e) par `RealisationQcmRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationQcmRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Fournit les collections relationnelles nécessaires aux filtres Select2 et modales.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return [
            'affectationQcmProjets' => $this->affectationQcmProjetService->allForSelect(),
            'qcms' => $this->qcmService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatRealisationQcms' => EtatRealisationQcm::with('sysColor')->get(),
            'questions' => $this->questionService->allForSelect(),
            'propositionReponses' => $this->propositionReponseService->allForSelect(),
            'realisationUaPrototypes' => $this->realisationUaPrototypeService->allForSelect(),
            'reponseQcmPermissions' => $this->buildEntityPermissions('reponseQcm'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->realisationQcmService->getRelationsSummary($item);
    }

    public function initQcm(Request $request, string $id)
    {
        $this->realisationQcmService->initQcm($id);
        if ($request->ajax()) {
            return JsonResponseHelper::success('Le QCM a été réinitialisé avec succès');
        }
        return redirect()->route('realisationQcms.index')->with(
            'success',
            'Le QCM a été réinitialisé avec succès'
        );
    }
}
