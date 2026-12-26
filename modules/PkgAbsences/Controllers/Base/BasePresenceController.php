<?php
// Gapp v3



namespace Modules\PkgAbsences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAbsences\App\Exports\PresenceExport;
use Modules\PkgAbsences\App\Imports\PresenceImport;
use Modules\PkgAbsences\App\Requests\PresenceRequest;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Presence.
 *
 * @gapp-version V3
 */
class BasePresenceController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'presence';
    protected string $viewPrefix = 'PkgAbsences::presence';
    protected string $routePrefix = 'presences';
    protected string $bulkIdsKey = 'presence_ids';
    protected string $formRequestClass = PresenceRequest::class;
    protected string $singularTranslationKey = 'PkgAbsences::presence.singular';
    protected string $pluralTranslationKey = 'PkgAbsences::presence.plural';

    protected array $filterableFields = ['seance_formation_id', 'apprenant_id'];
    protected array $nullableFields = ['confirme_apprenant_at', 'remarque'];
    protected array $booleanFields = ['est_present'];
    protected array $defaultFormValues = [
        'seance_formation_id' => '',
        'apprenant_id' => '',
        'confirme_apprenant_at' => '',
        'est_present' => false,
        'remarque' => '',
    ];

    protected ?string $exportClass = PresenceExport::class;
    protected ?string $importClass = PresenceImport::class;

    protected PresenceService $presenceService;
    protected SeanceFormationService $seanceFormationService;
    protected ApprenantService $apprenantService;
    protected RealisationTacheService $realisationTacheService;

    /**
     * Initialise les services nécessaires à l'entité Presence et à ses sélecteurs relationnels.
     */
    public function __construct(
        PresenceService $presenceService,
        SeanceFormationService $seanceFormationService,
        ApprenantService $apprenantService,
        RealisationTacheService $realisationTacheService
    ) {
        parent::__construct();
        $this->service = $presenceService;
        $this->presenceService = $presenceService;
        $this->seanceFormationService = $seanceFormationService;
        $this->apprenantService = $apprenantService;
        $this->realisationTacheService = $realisationTacheService;
    }

    /**
     * Crée un(e) presence validé(e) par `PresenceRequest` via `CrudController::handleStore()`.
     */
    public function store(PresenceRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) presence validé(e) par `PresenceRequest` via `CrudController::handleUpdate()`.
     */
    public function update(PresenceRequest $request, string $id)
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
            'seanceFormations' => $this->seanceFormationService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'ancienEtatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'presenceTacheAbsencePermissions' => $this->buildEntityPermissions('presenceTacheAbsence'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->presenceService->getRelationsSummary($item);
    }
}
