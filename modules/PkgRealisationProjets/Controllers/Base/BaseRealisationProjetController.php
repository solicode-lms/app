<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgEvaluateurs\Services\EvaluationRealisationProjetService;
use Modules\PkgQcm\Services\ReponseQcmService;
use Modules\PkgRealisationProjets\App\Exports\RealisationProjetExport;
use Modules\PkgRealisationProjets\App\Imports\RealisationProjetImport;
use Modules\PkgRealisationProjets\App\Requests\RealisationProjetRequest;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\EtatsRealisationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationProjet.
 *
 * @gapp-version V3
 */
class BaseRealisationProjetController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'realisationProjet';
    protected string $viewPrefix = 'PkgRealisationProjets::realisationProjet';
    protected string $routePrefix = 'realisationProjets';
    protected string $bulkIdsKey = 'realisationProjet_ids';
    protected string $formRequestClass = RealisationProjetRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationProjets::realisationProjet.singular';
    protected string $pluralTranslationKey = 'PkgRealisationProjets::realisationProjet.plural';

    protected array $filterableFields = ['affectation_projet_id', 'apprenant_id', 'etats_realisation_projet_id'];
    protected array $nullableFields = ['etats_realisation_projet_id', 'note_cache', 'date_fin', 'bareme_cache', 'progression_execution_cache'];
    protected array $booleanFields = ['cache_est_valide_prototype_premier_essai'];
    protected array $defaultFormValues = [
        'affectation_projet_id' => '',
        'apprenant_id' => '',
        'etats_realisation_projet_id' => '',
        'note_cache' => '',
        'date_debut' => '',
        'date_fin' => '',
        'bareme_cache' => '',
        'progression_execution_cache' => '',
    ];

    protected ?string $exportClass = RealisationProjetExport::class;
    protected ?string $importClass = RealisationProjetImport::class;

    protected RealisationProjetService $realisationProjetService;
    protected AffectationProjetService $affectationProjetService;
    protected ApprenantService $apprenantService;
    protected EtatsRealisationProjetService $etatsRealisationProjetService;
    protected TacheService $tacheService;
    protected TacheAffectationService $tacheAffectationService;
    protected EvaluateurService $evaluateurService;
    protected EvaluationRealisationProjetService $evaluationRealisationProjetService;
    protected UserService $userService;
    protected ChapitreService $chapitreService;
    protected RealisationUaService $realisationUaService;
    protected ReponseQcmService $reponseQcmService;
    protected LivrableService $livrableService;

    /**
     * Initialise les services nécessaires à l'entité RealisationProjet et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationProjetService $realisationProjetService,
        AffectationProjetService $affectationProjetService,
        ApprenantService $apprenantService,
        EtatsRealisationProjetService $etatsRealisationProjetService,
        TacheService $tacheService,
        TacheAffectationService $tacheAffectationService,
        EvaluateurService $evaluateurService,
        EvaluationRealisationProjetService $evaluationRealisationProjetService,
        UserService $userService,
        ChapitreService $chapitreService,
        RealisationUaService $realisationUaService,
        ReponseQcmService $reponseQcmService,
        LivrableService $livrableService
    ) {
        parent::__construct();
        $this->service = $realisationProjetService;
        $this->realisationProjetService = $realisationProjetService;
        $this->affectationProjetService = $affectationProjetService;
        $this->apprenantService = $apprenantService;
        $this->etatsRealisationProjetService = $etatsRealisationProjetService;
        $this->tacheService = $tacheService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->evaluateurService = $evaluateurService;
        $this->evaluationRealisationProjetService = $evaluationRealisationProjetService;
        $this->userService = $userService;
        $this->chapitreService = $chapitreService;
        $this->realisationUaService = $realisationUaService;
        $this->reponseQcmService = $reponseQcmService;
        $this->livrableService = $livrableService;
    }

    /**
     * Crée un(e) realisationProjet validé(e) par `RealisationProjetRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationProjetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationProjet validé(e) par `RealisationProjetRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationProjetRequest $request, string $id)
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
            'affectationProjets' => $this->affectationProjetService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatsRealisationProjets' => EtatsRealisationProjet::with('sysColor')->orderBy('ordre')->get(),
            'taches' => $this->tacheService->allForSelect(),
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'tacheAffectations' => $this->tacheAffectationService->allForSelect(),
            'realisationTachePermissions' => $this->buildEntityPermissions('realisationTache'),
            'evaluateurs' => $this->evaluateurService->allForSelect(),
            'evaluationRealisationProjets' => $this->evaluationRealisationProjetService->allForSelect(),
            'evaluationRealisationTachePermissions' => $this->buildEntityPermissions('evaluationRealisationTache'),
            'users' => $this->userService->allForSelect(),
            'historiqueRealisationTachePermissions' => $this->buildEntityPermissions('historiqueRealisationTache'),
            'chapitres' => $this->chapitreService->allForSelect(),
            'etatRealisationChapitres' => EtatRealisationChapitre::with('sysColor')->orderBy('ordre')->get(),
            'realisationUas' => $this->realisationUaService->allForSelect(),
            'realisationChapitrePermissions' => $this->buildEntityPermissions('realisationChapitre'),
            'realisationUaProjetPermissions' => $this->buildEntityPermissions('realisationUaProjet'),
            'reponseQcms' => $this->reponseQcmService->allForSelect(),
            'realisationUaPrototypePermissions' => $this->buildEntityPermissions('realisationUaPrototype'),
            'livrables' => $this->livrableService->allForSelect(),
            'livrablesRealisationPermissions' => $this->buildEntityPermissions('livrablesRealisation'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->realisationProjetService->getRelationsSummary($item);
    }
}
