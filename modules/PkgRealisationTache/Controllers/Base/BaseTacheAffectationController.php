<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\App\Exports\TacheAffectationExport;
use Modules\PkgRealisationTache\App\Imports\TacheAffectationImport;
use Modules\PkgRealisationTache\App\Requests\TacheAffectationRequest;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité TacheAffectation.
 *
 * @gapp-version V3
 */
class BaseTacheAffectationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'tacheAffectation';
    protected string $viewPrefix = 'PkgRealisationTache::tacheAffectation';
    protected string $routePrefix = 'tacheAffectations';
    protected string $bulkIdsKey = 'tacheAffectation_ids';
    protected string $formRequestClass = TacheAffectationRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationTache::tacheAffectation.singular';
    protected string $pluralTranslationKey = 'PkgRealisationTache::tacheAffectation.plural';

    protected array $filterableFields = ['tache_id', 'affectation_projet_id'];
    protected array $nullableFields = ['seuil_live_coding', 'apprenant_live_coding_cache', 'date_fin_live_coding_collectif'];
    protected array $defaultFormValues = [
        'tache_id' => '',
        'affectation_projet_id' => '',
        'pourcentage_realisation_cache' => '',
        'seuil_live_coding' => '',
        'apprenant_live_coding_cache' => '',
        'date_fin_live_coding_collectif' => '',
    ];

    protected ?string $exportClass = TacheAffectationExport::class;
    protected ?string $importClass = TacheAffectationImport::class;

    protected TacheAffectationService $tacheAffectationService;
    protected TacheService $tacheService;
    protected AffectationProjetService $affectationProjetService;
    protected RealisationProjetService $realisationProjetService;
    protected RealisationTacheService $realisationTacheService;
    protected UserService $userService;
    protected PresenceService $presenceService;
    protected FormateurService $formateurService;

    /**
     * Initialise les services nécessaires à l'entité TacheAffectation et à ses sélecteurs relationnels.
     */
    public function __construct(
        TacheAffectationService $tacheAffectationService,
        TacheService $tacheService,
        AffectationProjetService $affectationProjetService,
        RealisationProjetService $realisationProjetService,
        RealisationTacheService $realisationTacheService,
        UserService $userService,
        PresenceService $presenceService,
        FormateurService $formateurService
    ) {
        parent::__construct();
        $this->service = $tacheAffectationService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->tacheService = $tacheService;
        $this->affectationProjetService = $affectationProjetService;
        $this->realisationProjetService = $realisationProjetService;
        $this->realisationTacheService = $realisationTacheService;
        $this->userService = $userService;
        $this->presenceService = $presenceService;
        $this->formateurService = $formateurService;
    }

    /**
     * Crée un(e) tacheAffectation validé(e) par `TacheAffectationRequest` via `CrudController::handleStore()`.
     */
    public function store(TacheAffectationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) tacheAffectation validé(e) par `TacheAffectationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(TacheAffectationRequest $request, string $id)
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
            'taches' => $this->tacheService->all(),
            'affectationProjets' => $this->affectationProjetService->all(),
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjets' => $this->realisationProjetService->all(),
            'tacheAffectations' => $this->tacheAffectationService->all(),
            'realisationTachePermissions' => $this->buildEntityPermissions('realisationTache'),
            'realisationTaches' => $this->realisationTacheService->all(),
            'users' => $this->userService->all(),
            'historiqueRealisationTachePermissions' => $this->buildEntityPermissions('historiqueRealisationTache'),
            'liveCodingPermissions' => $this->buildEntityPermissions('liveCoding'),
            'presences' => $this->presenceService->all(),
            'ancienEtatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'presenceTacheAbsencePermissions' => $this->buildEntityPermissions('presenceTacheAbsence'),
            'revisionTachePermissions' => $this->buildEntityPermissions('revisionTache'),
            'formateurs' => $this->formateurService->all(),
            'suiviAccompagnementPermissions' => $this->buildEntityPermissions('suiviAccompagnement'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->tacheAffectationService->getRelationsSummary($item);
    }
}
