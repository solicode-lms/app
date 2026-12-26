<?php
// Gapp v3



namespace Modules\PkgQcm\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprentissage\Services\RealisationUaPrototypeService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgQcm\App\Exports\QcmExport;
use Modules\PkgQcm\App\Imports\QcmImport;
use Modules\PkgQcm\App\Requests\QcmRequest;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Services\AffectationQcmProjetService;
use Modules\PkgQcm\Services\PropositionReponseService;
use Modules\PkgQcm\Services\QcmService;
use Modules\PkgQcm\Services\QuestionService;
use Modules\PkgQcm\Services\RealisationQcmService;
use Modules\PkgQcm\Services\ReponseQcmService;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Qcm.
 *
 * @gapp-version V3
 */
class BaseQcmController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'qcm';
    protected string $viewPrefix = 'PkgQcm::qcm';
    protected string $routePrefix = 'qcms';
    protected string $bulkIdsKey = 'qcm_ids';
    protected string $formRequestClass = QcmRequest::class;
    protected string $singularTranslationKey = 'PkgQcm::qcm.singular';
    protected string $pluralTranslationKey = 'PkgQcm::qcm.plural';

    protected array $filterableFields = ['formateur_id'];
    protected array $nullableFields = ['description', 'duree_minutes', 'formateur_id'];
    protected array $booleanFields = ['is_duree_limitee', 'is_publie'];
    protected array $defaultFormValues = [
        'titre' => '',
        'description' => '',
        'duree_minutes' => '',
        'is_duree_limitee' => false,
        'is_publie' => false,
        'formateur_id' => '',
    ];

    protected ?string $exportClass = QcmExport::class;
    protected ?string $importClass = QcmImport::class;

    protected QcmService $qcmService;
    protected FormateurService $formateurService;
    protected AffectationProjetService $affectationProjetService;
    protected ApprenantService $apprenantService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected ReponseQcmService $reponseQcmService;
    protected RealisationQcmService $realisationQcmService;
    protected PropositionReponseService $propositionReponseService;
    protected RealisationUaPrototypeService $realisationUaPrototypeService;
    protected AffectationQcmProjetService $affectationQcmProjetService;
    protected QuestionService $questionService;

    /**
     * Initialise les services nécessaires à l'entité Qcm et à ses sélecteurs relationnels.
     */
    public function __construct(
        QcmService $qcmService,
        FormateurService $formateurService,
        AffectationProjetService $affectationProjetService,
        ApprenantService $apprenantService,
        UniteApprentissageService $uniteApprentissageService,
        ReponseQcmService $reponseQcmService,
        RealisationQcmService $realisationQcmService,
        PropositionReponseService $propositionReponseService,
        RealisationUaPrototypeService $realisationUaPrototypeService,
        AffectationQcmProjetService $affectationQcmProjetService,
        QuestionService $questionService
    ) {
        parent::__construct();
        $this->service = $qcmService;
        $this->qcmService = $qcmService;
        $this->formateurService = $formateurService;
        $this->affectationProjetService = $affectationProjetService;
        $this->apprenantService = $apprenantService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->reponseQcmService = $reponseQcmService;
        $this->realisationQcmService = $realisationQcmService;
        $this->propositionReponseService = $propositionReponseService;
        $this->realisationUaPrototypeService = $realisationUaPrototypeService;
        $this->affectationQcmProjetService = $affectationQcmProjetService;
        $this->questionService = $questionService;
    }

    /**
     * Crée un(e) qcm validé(e) par `QcmRequest` via `CrudController::handleStore()`.
     */
    public function store(QcmRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) qcm validé(e) par `QcmRequest` via `CrudController::handleUpdate()`.
     */
    public function update(QcmRequest $request, string $id)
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
            'formateurs' => $this->formateurService->allForSelect(),
            'affectationProjets' => $this->affectationProjetService->allForSelect(),
            'affectationQcmProjetPermissions' => $this->buildEntityPermissions('affectationQcmProjet'),
            'qcms' => $this->qcmService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatRealisationQcms' => EtatRealisationQcm::with('sysColor')->get(),
            'realisationQcmPermissions' => $this->buildEntityPermissions('realisationQcm'),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'questionPermissions' => $this->buildEntityPermissions('question'),
            'reponseQcms' => $this->reponseQcmService->allForSelect(),
            'propositionReponsePermissions' => $this->buildEntityPermissions('propositionReponse'),
            'realisationQcms' => $this->realisationQcmService->allForSelect(),
            'propositionReponses' => $this->propositionReponseService->allForSelect(),
            'realisationUaPrototypes' => $this->realisationUaPrototypeService->allForSelect(),
            'reponseQcmPermissions' => $this->buildEntityPermissions('reponseQcm'),
            'affectationQcmProjets' => $this->affectationQcmProjetService->allForSelect(),
            'questions' => $this->questionService->allForSelect(),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->qcmService->getRelationsSummary($item);
    }
}
