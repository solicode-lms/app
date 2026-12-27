<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCreationProjet\App\Exports\EquipeProjetExport;
use Modules\PkgCreationProjet\App\Imports\EquipeProjetImport;
use Modules\PkgCreationProjet\App\Requests\EquipeProjetRequest;
use Modules\PkgCreationProjet\Services\EquipeProjetService;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Services\PhaseProjetService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EquipeProjet.
 *
 * @gapp-version V3
 */
class BaseEquipeProjetController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'equipeProjet';
    protected string $viewPrefix = 'PkgCreationProjet::equipeProjet';
    protected string $routePrefix = 'equipeProjets';
    protected string $bulkIdsKey = 'equipeProjet_ids';
    protected string $formRequestClass = EquipeProjetRequest::class;
    protected string $singularTranslationKey = 'PkgCreationProjet::equipeProjet.singular';
    protected string $pluralTranslationKey = 'PkgCreationProjet::equipeProjet.plural';

    protected array $filterableFields = ['sys_color_id', 'projet_id'];
    protected array $nullableFields = ['description', 'sys_color_id'];
    protected array $defaultFormValues = [
        'nom' => '',
        'apprenants' => [],
        'description' => '',
        'sys_color_id' => '',
        'projet_id' => '',
    ];

    protected ?string $exportClass = EquipeProjetExport::class;
    protected ?string $importClass = EquipeProjetImport::class;

    protected EquipeProjetService $equipeProjetService;
    protected ApprenantService $apprenantService;
    protected SysColorService $sysColorService;
    protected ProjetService $projetService;
    protected PhaseProjetService $phaseProjetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected MobilisationUaService $mobilisationUaService;
    protected LivrableService $livrableService;

    /**
     * Initialise les services nécessaires à l'entité EquipeProjet et à ses sélecteurs relationnels.
     */
    public function __construct(
        EquipeProjetService $equipeProjetService,
        ApprenantService $apprenantService,
        SysColorService $sysColorService,
        ProjetService $projetService,
        PhaseProjetService $phaseProjetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        MobilisationUaService $mobilisationUaService,
        LivrableService $livrableService
    ) {
        parent::__construct();
        $this->service = $equipeProjetService;
        $this->equipeProjetService = $equipeProjetService;
        $this->apprenantService = $apprenantService;
        $this->sysColorService = $sysColorService;
        $this->projetService = $projetService;
        $this->phaseProjetService = $phaseProjetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->livrableService = $livrableService;
    }

    /**
     * Crée un(e) equipeProjet validé(e) par `EquipeProjetRequest` via `CrudController::handleStore()`.
     */
    public function store(EquipeProjetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) equipeProjet validé(e) par `EquipeProjetRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EquipeProjetRequest $request, string $id)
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
            'sysColors' => $this->sysColorService->allForSelect(),
            'projets' => $this->projetService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'phaseProjets' => $this->phaseProjetService->allForSelect(),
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
        return $this->equipeProjetService->getRelationsSummary($item);
    }
}
