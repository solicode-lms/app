<?php
// Gapp v3



namespace Modules\PkgCreationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Services\UserService;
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
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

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
    protected TacheService $tacheService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheAffectationService $tacheAffectationService;
    protected RealisationTacheService $realisationTacheService;
    protected UserService $userService;
    protected AffectationProjetService $affectationProjetService;

    /**
     * Initialise les services nécessaires à l'entité PhaseProjet et à ses sélecteurs relationnels.
     */
    public function __construct(
        PhaseProjetService $phaseProjetService,
        ProjetService $projetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        MobilisationUaService $mobilisationUaService,
        LivrableService $livrableService,
        TacheService $tacheService,
        RealisationProjetService $realisationProjetService,
        TacheAffectationService $tacheAffectationService,
        RealisationTacheService $realisationTacheService,
        UserService $userService,
        AffectationProjetService $affectationProjetService
    ) {
        parent::__construct();
        $this->service = $phaseProjetService;
        $this->phaseProjetService = $phaseProjetService;
        $this->projetService = $projetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->livrableService = $livrableService;
        $this->tacheService = $tacheService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->realisationTacheService = $realisationTacheService;
        $this->userService = $userService;
        $this->affectationProjetService = $affectationProjetService;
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
            'projets' => $this->projetService->all(),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'phaseProjets' => $this->phaseProjetService->all(),
            'phaseEvaluations' => $this->phaseEvaluationService->all(),
            'chapitres' => $this->chapitreService->all(),
            'mobilisationUas' => $this->mobilisationUaService->all(),
            'projetOrigineNotes' => $this->projetService->all(),
            'livrables' => $this->livrableService->all(),
            'tachePermissions' => $this->buildEntityPermissions('tache'),
            'taches' => $this->tacheService->all(),
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjets' => $this->realisationProjetService->all(),
            'tacheAffectations' => $this->tacheAffectationService->all(),
            'realisationTachePermissions' => $this->buildEntityPermissions('realisationTache'),
            'realisationTaches' => $this->realisationTacheService->all(),
            'users' => $this->userService->all(),
            'historiqueRealisationTachePermissions' => $this->buildEntityPermissions('historiqueRealisationTache'),
            'affectationProjets' => $this->affectationProjetService->all(),
            'tacheAffectationPermissions' => $this->buildEntityPermissions('tacheAffectation'),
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
