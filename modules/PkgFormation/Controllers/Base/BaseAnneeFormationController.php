<?php
// Gapp v3



namespace Modules\PkgFormation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgCreationProjet\Services\NatureLivrableService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgFormation\App\Exports\AnneeFormationExport;
use Modules\PkgFormation\App\Imports\AnneeFormationImport;
use Modules\PkgFormation\App\Requests\AnneeFormationRequest;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité AnneeFormation.
 *
 * @gapp-version V3
 */
class BaseAnneeFormationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'anneeFormation';
    protected string $viewPrefix = 'PkgFormation::anneeFormation';
    protected string $routePrefix = 'anneeFormations';
    protected string $bulkIdsKey = 'anneeFormation_ids';
    protected string $formRequestClass = AnneeFormationRequest::class;
    protected string $singularTranslationKey = 'PkgFormation::anneeFormation.singular';
    protected string $pluralTranslationKey = 'PkgFormation::anneeFormation.plural';

    protected array $defaultFormValues = [
        'titre' => '',
        'date_debut' => '',
        'date_fin' => '',
    ];

    protected ?string $exportClass = AnneeFormationExport::class;
    protected ?string $importClass = AnneeFormationImport::class;

    protected AnneeFormationService $anneeFormationService;
    protected ProjetService $projetService;
    protected GroupeService $groupeService;
    protected EvaluateurService $evaluateurService;
    protected ApprenantService $apprenantService;
    protected TacheService $tacheService;
    protected FiliereService $filiereService;
    protected FormateurService $formateurService;
    protected SessionFormationService $sessionFormationService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected NatureLivrableService $natureLivrableService;

    /**
     * Initialise les services nécessaires à l'entité AnneeFormation et à ses sélecteurs relationnels.
     */
    public function __construct(
        AnneeFormationService $anneeFormationService,
        ProjetService $projetService,
        GroupeService $groupeService,
        EvaluateurService $evaluateurService,
        ApprenantService $apprenantService,
        TacheService $tacheService,
        FiliereService $filiereService,
        FormateurService $formateurService,
        SessionFormationService $sessionFormationService,
        UniteApprentissageService $uniteApprentissageService,
        NatureLivrableService $natureLivrableService
    ) {
        parent::__construct();
        $this->service = $anneeFormationService;
        $this->anneeFormationService = $anneeFormationService;
        $this->projetService = $projetService;
        $this->groupeService = $groupeService;
        $this->evaluateurService = $evaluateurService;
        $this->apprenantService = $apprenantService;
        $this->tacheService = $tacheService;
        $this->filiereService = $filiereService;
        $this->formateurService = $formateurService;
        $this->sessionFormationService = $sessionFormationService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->natureLivrableService = $natureLivrableService;
    }

    /**
     * Crée un(e) anneeFormation validé(e) par `AnneeFormationRequest` via `CrudController::handleStore()`.
     */
    public function store(AnneeFormationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) anneeFormation validé(e) par `AnneeFormationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(AnneeFormationRequest $request, string $id)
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
            'groupes' => $this->groupeService->all(),
            'evaluateurs' => $this->evaluateurService->all(),
            'affectationProjetPermissions' => $this->buildEntityPermissions('affectationProjet'),
            'apprenants' => $this->apprenantService->all(),
            'etatsRealisationProjets' => EtatsRealisationProjet::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjetPermissions' => $this->buildEntityPermissions('realisationProjet'),
            'taches' => $this->tacheService->all(),
            'tacheAffectationPermissions' => $this->buildEntityPermissions('tacheAffectation'),
            'filieres' => $this->filiereService->all(),
            'formateurs' => $this->formateurService->all(),
            'groupePermissions' => $this->buildEntityPermissions('groupe'),
            'anneeFormations' => $this->anneeFormationService->all(),
            'sessionFormations' => $this->sessionFormationService->all(),
            'projetPermissions' => $this->buildEntityPermissions('projet'),
            'sessionFormationPermissions' => $this->buildEntityPermissions('sessionFormation'),
            'uniteApprentissages' => $this->uniteApprentissageService->all(),
            'alignementUaPermissions' => $this->buildEntityPermissions('alignementUa'),
            'natureLivrables' => $this->natureLivrableService->all(),
            'livrableSessionPermissions' => $this->buildEntityPermissions('livrableSession'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->anneeFormationService->getRelationsSummary($item);
    }
}
