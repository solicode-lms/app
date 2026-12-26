<?php
// Gapp v3



namespace Modules\PkgEvaluateurs\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgEvaluateurs\App\Exports\EvaluateurExport;
use Modules\PkgEvaluateurs\App\Imports\EvaluateurImport;
use Modules\PkgEvaluateurs\App\Requests\EvaluateurRequest;
use Modules\PkgEvaluateurs\Models\EtatEvaluationProjet;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Evaluateur.
 *
 * @gapp-version V3
 */
class BaseEvaluateurController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'evaluateur';
    protected string $viewPrefix = 'PkgEvaluateurs::evaluateur';
    protected string $routePrefix = 'evaluateurs';
    protected string $bulkIdsKey = 'evaluateur_ids';
    protected string $formRequestClass = EvaluateurRequest::class;
    protected string $singularTranslationKey = 'PkgEvaluateurs::evaluateur.singular';
    protected string $pluralTranslationKey = 'PkgEvaluateurs::evaluateur.plural';

    protected array $filterableFields = ['user_id'];
    protected array $nullableFields = ['organism', 'telephone', 'user_id'];
    protected array $defaultFormValues = [
        'nom' => '',
        'prenom' => '',
        'email' => '',
        'organism' => '',
        'telephone' => '',
        'user_id' => '',
        'affectationProjets' => [],
    ];

    protected ?string $exportClass = EvaluateurExport::class;
    protected ?string $importClass = EvaluateurImport::class;

    protected EvaluateurService $evaluateurService;
    protected UserService $userService;
    protected AffectationProjetService $affectationProjetService;
    protected RealisationProjetService $realisationProjetService;
    protected RealisationTacheService $realisationTacheService;

    /**
     * Initialise les services nécessaires à l'entité Evaluateur et à ses sélecteurs relationnels.
     */
    public function __construct(
        EvaluateurService $evaluateurService,
        UserService $userService,
        AffectationProjetService $affectationProjetService,
        RealisationProjetService $realisationProjetService,
        RealisationTacheService $realisationTacheService
    ) {
        parent::__construct();
        $this->service = $evaluateurService;
        $this->evaluateurService = $evaluateurService;
        $this->userService = $userService;
        $this->affectationProjetService = $affectationProjetService;
        $this->realisationProjetService = $realisationProjetService;
        $this->realisationTacheService = $realisationTacheService;
    }

    /**
     * Crée un(e) evaluateur validé(e) par `EvaluateurRequest` via `CrudController::handleStore()`.
     */
    public function store(EvaluateurRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) evaluateur validé(e) par `EvaluateurRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EvaluateurRequest $request, string $id)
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
            'users' => $this->userService->allForSelect(),
            'affectationProjets' => $this->affectationProjetService->allForSelect(),
            'realisationProjets' => $this->realisationProjetService->allForSelect(),
            'etatEvaluationProjets' => EtatEvaluationProjet::with('sysColor')->orderBy('ordre')->get(),
            'evaluationRealisationProjetPermissions' => $this->buildEntityPermissions('evaluationRealisationProjet'),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'evaluateurs' => $this->evaluateurService->allForSelect(),
            'evaluationRealisationTachePermissions' => $this->buildEntityPermissions('evaluationRealisationTache'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->evaluateurService->getRelationsSummary($item);
    }

    public function initPassword(Request $request, string $id)
    {
        $this->evaluateurService->initPassword($id);
        if ($request->ajax()) {
            return JsonResponseHelper::success('Le mot de passe a été modifier avec succès');
        }
        return redirect()->route('evaluateurs.index')->with(
            'success',
            'Le mot de passe a été modifier avec succès'
        );
    }
}
