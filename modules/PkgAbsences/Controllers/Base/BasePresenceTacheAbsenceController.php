<?php
// Gapp v3



namespace Modules\PkgAbsences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAbsences\App\Exports\PresenceTacheAbsenceExport;
use Modules\PkgAbsences\App\Imports\PresenceTacheAbsenceImport;
use Modules\PkgAbsences\App\Requests\PresenceTacheAbsenceRequest;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\PresenceTacheAbsenceService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité PresenceTacheAbsence.
 *
 * @gapp-version V3
 */
class BasePresenceTacheAbsenceController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'presenceTacheAbsence';
    protected string $viewPrefix = 'PkgAbsences::presenceTacheAbsence';
    protected string $routePrefix = 'presenceTacheAbsences';
    protected string $bulkIdsKey = 'presenceTacheAbsence_ids';
    protected string $formRequestClass = PresenceTacheAbsenceRequest::class;
    protected string $singularTranslationKey = 'PkgAbsences::presenceTacheAbsence.singular';
    protected string $pluralTranslationKey = 'PkgAbsences::presenceTacheAbsence.plural';

    protected array $filterableFields = ['presence_id', 'realisation_tache_id', 'ancien_etat_realisation_tache_id'];
    protected array $defaultFormValues = [
        'presence_id' => '',
        'realisation_tache_id' => '',
        'ancien_etat_realisation_tache_id' => '',
    ];

    protected ?string $exportClass = PresenceTacheAbsenceExport::class;
    protected ?string $importClass = PresenceTacheAbsenceImport::class;

    protected PresenceTacheAbsenceService $presenceTacheAbsenceService;
    protected PresenceService $presenceService;
    protected RealisationTacheService $realisationTacheService;
    protected EtatRealisationTacheService $etatRealisationTacheService;

    /**
     * Initialise les services nécessaires à l'entité PresenceTacheAbsence et à ses sélecteurs relationnels.
     */
    public function __construct(
        PresenceTacheAbsenceService $presenceTacheAbsenceService,
        PresenceService $presenceService,
        RealisationTacheService $realisationTacheService,
        EtatRealisationTacheService $etatRealisationTacheService
    ) {
        parent::__construct();
        $this->service = $presenceTacheAbsenceService;
        $this->presenceTacheAbsenceService = $presenceTacheAbsenceService;
        $this->presenceService = $presenceService;
        $this->realisationTacheService = $realisationTacheService;
        $this->etatRealisationTacheService = $etatRealisationTacheService;
    }

    /**
     * Crée un(e) presenceTacheAbsence validé(e) par `PresenceTacheAbsenceRequest` via `CrudController::handleStore()`.
     */
    public function store(PresenceTacheAbsenceRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) presenceTacheAbsence validé(e) par `PresenceTacheAbsenceRequest` via `CrudController::handleUpdate()`.
     */
    public function update(PresenceTacheAbsenceRequest $request, string $id)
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
            'presences' => $this->presenceService->all(),
            'realisationTaches' => $this->realisationTacheService->all(),
            'ancienEtatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
        ];
    }
}
