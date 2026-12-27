<?php
// Gapp v3



namespace Modules\PkgCreationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\App\Exports\PhaseProjetExport;
use Modules\PkgCreationTache\App\Imports\PhaseProjetImport;
use Modules\PkgCreationTache\App\Requests\PhaseProjetRequest;
use Modules\PkgCreationTache\Services\PhaseProjetService;

/**
 * Contrôleur de base généré par Gapp pour l'entité PhaseProjet.
 *
 * @gapp-version V3
 */
class BasePhaseProjetController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'phaseProjet';
    protected string $viewPrefix = 'PkgCreationTache::phaseProjet';
    protected string $routePrefix = 'phaseProjets';
    protected string $bulkIdsKey = 'phaseProjet_ids';
    protected string $formRequestClass = PhaseProjetRequest::class;
    protected string $singularTranslationKey = 'PkgCreationTache::phaseProjet.singular';
    protected string $pluralTranslationKey = 'PkgCreationTache::phaseProjet.plural';

    protected array $defaultFormValues = [
        'ordre' => '',
        'nom' => '',
        'description' => '',
        'code' => '',
    ];

    protected ?string $exportClass = PhaseProjetExport::class;
    protected ?string $importClass = PhaseProjetImport::class;

    protected PhaseProjetService $phaseProjetService;
    protected ProjetService $projetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected MobilisationUaService $mobilisationUaService;
    protected LivrableService $livrableService;

    /**
     * Initialise les services nécessaires à l'entité PhaseProjet et à ses sélecteurs relationnels.
     */
    public function __construct(
        PhaseProjetService $phaseProjetService,
        ProjetService $projetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        MobilisationUaService $mobilisationUaService,
        LivrableService $livrableService
    ) {
        parent::__construct();
        $this->service = $phaseProjetService;
        $this->phaseProjetService = $phaseProjetService;
        $this->projetService = $projetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->livrableService = $livrableService;
    }

    /**
     * Crée un(e) phaseProjet validé(e) par `PhaseProjetRequest` via `CrudController::handleStore()`.
     */
    public function store(PhaseProjetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) phaseProjet validé(e) par `PhaseProjetRequest` via `CrudController::handleUpdate()`.
     */
    public function update(PhaseProjetRequest $request, string $id)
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
            'projets' => $this->projetService->allForSelect(),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'phaseEvaluations' => $this->phaseEvaluationService->allForSelect(),
            'chapitres' => $this->chapitreService->allForSelect(),
            'mobilisationUas' => $this->mobilisationUaService->allForSelect(),
            'projetOrigineNotes' => $this->projetService->allForSelect(),
            'livrables' => $this->livrableService->allForSelect(),
            'tachePermissions' => $this->buildEntityPermissions('tache'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->phaseProjetService->getRelationsSummary($item);
    }
}
