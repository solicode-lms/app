<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgRealisationProjets\App\Exports\LivrablesRealisationExport;
use Modules\PkgRealisationProjets\App\Imports\LivrablesRealisationImport;
use Modules\PkgRealisationProjets\App\Requests\LivrablesRealisationRequest;
use Modules\PkgRealisationProjets\Services\LivrablesRealisationService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;

/**
 * Contrôleur de base généré par Gapp pour l'entité LivrablesRealisation.
 *
 * @gapp-version V3
 */
class BaseLivrablesRealisationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'livrablesRealisation';
    protected string $viewPrefix = 'PkgRealisationProjets::livrablesRealisation';
    protected string $routePrefix = 'livrablesRealisations';
    protected string $bulkIdsKey = 'livrablesRealisation_ids';
    protected string $formRequestClass = LivrablesRealisationRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationProjets::livrablesRealisation.singular';
    protected string $pluralTranslationKey = 'PkgRealisationProjets::livrablesRealisation.plural';

    protected array $filterableFields = ['livrable_id', 'realisation_projet_id'];
    protected array $nullableFields = ['lien', 'description'];
    protected array $defaultFormValues = [
        'livrable_id' => '',
        'lien' => '',
        'titre' => '',
        'description' => '',
        'realisation_projet_id' => '',
    ];

    protected ?string $exportClass = LivrablesRealisationExport::class;
    protected ?string $importClass = LivrablesRealisationImport::class;

    protected LivrablesRealisationService $livrablesRealisationService;
    protected LivrableService $livrableService;
    protected RealisationProjetService $realisationProjetService;

    /**
     * Initialise les services nécessaires à l'entité LivrablesRealisation et à ses sélecteurs relationnels.
     */
    public function __construct(
        LivrablesRealisationService $livrablesRealisationService,
        LivrableService $livrableService,
        RealisationProjetService $realisationProjetService
    ) {
        parent::__construct();
        $this->service = $livrablesRealisationService;
        $this->livrablesRealisationService = $livrablesRealisationService;
        $this->livrableService = $livrableService;
        $this->realisationProjetService = $realisationProjetService;
    }

    /**
     * Crée un(e) livrablesRealisation validé(e) par `LivrablesRealisationRequest` via `CrudController::handleStore()`.
     */
    public function store(LivrablesRealisationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) livrablesRealisation validé(e) par `LivrablesRealisationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(LivrablesRealisationRequest $request, string $id)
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
            'livrables' => $this->livrableService->allForSelect(),
            'realisationProjets' => $this->realisationProjetService->allForSelect(),
        ];
    }
}
