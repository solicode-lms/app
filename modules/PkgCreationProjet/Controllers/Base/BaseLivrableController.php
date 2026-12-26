<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCreationProjet\App\Exports\LivrableExport;
use Modules\PkgCreationProjet\App\Imports\LivrableImport;
use Modules\PkgCreationProjet\App\Requests\LivrableRequest;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationProjet\Services\NatureLivrableService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Services\TacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Livrable.
 *
 * @gapp-version V3
 */
class BaseLivrableController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'livrable';
    protected string $viewPrefix = 'PkgCreationProjet::livrable';
    protected string $routePrefix = 'livrables';
    protected string $bulkIdsKey = 'livrable_ids';
    protected string $formRequestClass = LivrableRequest::class;
    protected string $singularTranslationKey = 'PkgCreationProjet::livrable.singular';
    protected string $pluralTranslationKey = 'PkgCreationProjet::livrable.plural';

    protected array $filterableFields = ['nature_livrable_id', 'projet_id'];
    protected array $nullableFields = ['description'];
    protected array $booleanFields = ['is_affichable_seulement_par_formateur'];
    protected array $defaultFormValues = [
        'nature_livrable_id' => '',
        'titre' => '',
        'projet_id' => '',
        'description' => '',
        'is_affichable_seulement_par_formateur' => false,
        'taches' => [],
    ];

    protected ?string $exportClass = LivrableExport::class;
    protected ?string $importClass = LivrableImport::class;

    protected LivrableService $livrableService;
    protected NatureLivrableService $natureLivrableService;
    protected ProjetService $projetService;
    protected TacheService $tacheService;

    /**
     * Initialise les services nécessaires à l'entité Livrable et à ses sélecteurs relationnels.
     */
    public function __construct(
        LivrableService $livrableService,
        NatureLivrableService $natureLivrableService,
        ProjetService $projetService,
        TacheService $tacheService
    ) {
        parent::__construct();
        $this->service = $livrableService;
        $this->livrableService = $livrableService;
        $this->natureLivrableService = $natureLivrableService;
        $this->projetService = $projetService;
        $this->tacheService = $tacheService;
    }

    /**
     * Crée un(e) livrable validé(e) par `LivrableRequest` via `CrudController::handleStore()`.
     */
    public function store(LivrableRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) livrable validé(e) par `LivrableRequest` via `CrudController::handleUpdate()`.
     */
    public function update(LivrableRequest $request, string $id)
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
            'natureLivrables' => $this->natureLivrableService->all(),
            'projets' => $this->projetService->all(),
            'taches' => $this->tacheService->all(),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->livrableService->getRelationsSummary($item);
    }
}
