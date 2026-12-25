<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\App\Exports\RealisationTacheExport;
use Modules\PkgRealisationTache\App\Imports\RealisationTacheImport;
use Modules\PkgRealisationTache\App\Requests\RealisationTacheRequest;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationTache.
 *
 * @gapp-version V3
 */
class BaseRealisationTacheController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'realisationTache';
    protected string $viewPrefix = 'PkgRealisationTache::realisationTache';
    protected string $routePrefix = 'realisationTaches';
    protected string $bulkIdsKey = 'realisationTache_ids';
    protected string $formRequestClass = RealisationTacheRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationTache::realisationTache.singular';
    protected string $pluralTranslationKey = 'PkgRealisationTache::realisationTache.plural';

    protected array $filterableFields = ['tache_id', 'etat_realisation_tache_id', 'realisation_projet_id', 'tache_affectation_id'];
    protected array $nullableFields = ['remarque_evaluateur', 'note', 'remarques_formateur', 'remarques_apprenant'];
    protected array $booleanFields = ['is_live_coding'];
    protected array $defaultFormValues = [
        'tache_id' => '',
        'etat_realisation_tache_id' => '',
        'remarque_evaluateur' => '',
        'note' => '',
        'is_live_coding' => false,
        'remarques_formateur' => '',
        'remarques_apprenant' => '',
    ];

    protected ?string $exportClass = RealisationTacheExport::class;
    protected ?string $importClass = RealisationTacheImport::class;

    protected RealisationTacheService $realisationTacheService;
    protected TacheService $tacheService;
    protected EtatRealisationTacheService $etatRealisationTacheService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheAffectationService $tacheAffectationService;
    protected UserService $userService;
    protected PresenceService $presenceService;
    protected FormateurService $formateurService;

    /**
     * Initialise les services nécessaires à l'entité RealisationTache et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationTacheService $realisationTacheService,
        TacheService $tacheService,
        EtatRealisationTacheService $etatRealisationTacheService,
        RealisationProjetService $realisationProjetService,
        TacheAffectationService $tacheAffectationService,
        UserService $userService,
        PresenceService $presenceService,
        FormateurService $formateurService
    ) {
        parent::__construct();
        $this->service = $realisationTacheService;
        $this->realisationTacheService = $realisationTacheService;
        $this->tacheService = $tacheService;
        $this->etatRealisationTacheService = $etatRealisationTacheService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->userService = $userService;
        $this->presenceService = $presenceService;
        $this->formateurService = $formateurService;
    }

    /**
     * Crée un(e) realisationTache validé(e) par `RealisationTacheRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationTacheRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationTache validé(e) par `RealisationTacheRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationTacheRequest $request, string $id)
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
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjets' => $this->realisationProjetService->all(),
            'tacheAffectations' => $this->tacheAffectationService->all(),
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
        return $this->realisationTacheService->getRelationsSummary($item);
    }
}
