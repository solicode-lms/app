<?php
// Gapp v3



namespace Modules\PkgQcm\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprentissage\Services\RealisationUaPrototypeService;
use Modules\PkgQcm\App\Exports\AffectationQcmProjetExport;
use Modules\PkgQcm\App\Imports\AffectationQcmProjetImport;
use Modules\PkgQcm\App\Requests\AffectationQcmProjetRequest;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Services\AffectationQcmProjetService;
use Modules\PkgQcm\Services\PropositionReponseService;
use Modules\PkgQcm\Services\QcmService;
use Modules\PkgQcm\Services\QuestionService;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;

/**
 * Contrôleur de base généré par Gapp pour l'entité AffectationQcmProjet.
 *
 * @gapp-version V3
 */
class BaseAffectationQcmProjetController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'affectationQcmProjet';
    protected string $viewPrefix = 'PkgQcm::affectationQcmProjet';
    protected string $routePrefix = 'affectationQcmProjets';
    protected string $bulkIdsKey = 'affectationQcmProjet_ids';
    protected string $formRequestClass = AffectationQcmProjetRequest::class;
    protected string $singularTranslationKey = 'PkgQcm::affectationQcmProjet.singular';
    protected string $pluralTranslationKey = 'PkgQcm::affectationQcmProjet.plural';

    protected array $filterableFields = ['qcm_id', 'affectation_projet_id'];
    protected array $nullableFields = ['date_affectation'];
    protected array $booleanFields = ['saise_automatique_note_qcm'];
    protected array $defaultFormValues = [
        'qcm_id' => '',
        'affectation_projet_id' => '',
        'date_affectation' => '',
        'saise_automatique_note_qcm' => false,
    ];

    protected ?string $exportClass = AffectationQcmProjetExport::class;
    protected ?string $importClass = AffectationQcmProjetImport::class;

    protected AffectationQcmProjetService $affectationQcmProjetService;
    protected QcmService $qcmService;
    protected AffectationProjetService $affectationProjetService;
    protected ApprenantService $apprenantService;
    protected QuestionService $questionService;
    protected PropositionReponseService $propositionReponseService;
    protected RealisationUaPrototypeService $realisationUaPrototypeService;

    /**
     * Initialise les services nécessaires à l'entité AffectationQcmProjet et à ses sélecteurs relationnels.
     */
    public function __construct(
        AffectationQcmProjetService $affectationQcmProjetService,
        QcmService $qcmService,
        AffectationProjetService $affectationProjetService,
        ApprenantService $apprenantService,
        QuestionService $questionService,
        PropositionReponseService $propositionReponseService,
        RealisationUaPrototypeService $realisationUaPrototypeService
    ) {
        parent::__construct();
        $this->service = $affectationQcmProjetService;
        $this->affectationQcmProjetService = $affectationQcmProjetService;
        $this->qcmService = $qcmService;
        $this->affectationProjetService = $affectationProjetService;
        $this->apprenantService = $apprenantService;
        $this->questionService = $questionService;
        $this->propositionReponseService = $propositionReponseService;
        $this->realisationUaPrototypeService = $realisationUaPrototypeService;
    }

    /**
     * Crée un(e) affectationQcmProjet validé(e) par `AffectationQcmProjetRequest` via `CrudController::handleStore()`.
     */
    public function store(AffectationQcmProjetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) affectationQcmProjet validé(e) par `AffectationQcmProjetRequest` via `CrudController::handleUpdate()`.
     */
    public function update(AffectationQcmProjetRequest $request, string $id)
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
            'qcms' => $this->qcmService->allForSelect(),
            'affectationProjets' => $this->affectationProjetService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatRealisationQcms' => EtatRealisationQcm::with('sysColor')->get(),
            'realisationQcmPermissions' => $this->buildEntityPermissions('realisationQcm'),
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
        return $this->affectationQcmProjetService->getRelationsSummary($item);
    }
}
