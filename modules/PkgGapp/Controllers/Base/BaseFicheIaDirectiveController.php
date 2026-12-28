<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Requests\FicheIaDirectiveRequest;
use Modules\PkgGapp\Services\FicheIaDirectiveService;
use Modules\PkgGapp\Services\GappEntityService;

/**
 * Contrôleur de base généré par Gapp pour l'entité FicheIaDirective.
 *
 * @gapp-version V3
 */
class BaseFicheIaDirectiveController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'ficheIaDirective';
    protected string $viewPrefix = 'PkgGapp::ficheIaDirective';
    protected string $routePrefix = 'ficheIaDirectives';
    protected string $bulkIdsKey = 'ficheIaDirective_ids';
    protected string $formRequestClass = FicheIaDirectiveRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::ficheIaDirective.singular';
    protected string $pluralTranslationKey = 'PkgGapp::ficheIaDirective.plural';

    protected array $filterableFields = ['gapp_entity_id', 'scope', 'type_demande', 'statut'];
    protected array $nullableFields = ['gapp_entity_id', 'target_key', 'contexte_snapshot', 'reponse_ia'];
    protected array $defaultFormValues = [
        'gapp_entity_id' => '',
        'scope' => 'entity',
        'target_key' => '',
        'type_demande' => 'mixte',
        'statut' => 'en_attente_ia',
        'demande_concepteur' => '',
        'contexte_snapshot' => '',
        'reponse_ia' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected FicheIaDirectiveService $ficheIaDirectiveService;
    protected GappEntityService $gappEntityService;

    /**
     * Initialise les services nécessaires à l'entité FicheIaDirective et à ses sélecteurs relationnels.
     */
    public function __construct(
        FicheIaDirectiveService $ficheIaDirectiveService,
        GappEntityService $gappEntityService
    ) {
        parent::__construct();
        $this->service = $ficheIaDirectiveService;
        $this->ficheIaDirectiveService = $ficheIaDirectiveService;
        $this->gappEntityService = $gappEntityService;
    }

    /**
     * Crée un(e) ficheIaDirective validé(e) par `FicheIaDirectiveRequest` via `CrudController::handleStore()`.
     */
    public function store(FicheIaDirectiveRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) ficheIaDirective validé(e) par `FicheIaDirectiveRequest` via `CrudController::handleUpdate()`.
     */
    public function update(FicheIaDirectiveRequest $request, string $id)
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
            'gappEntities' => $this->gappEntityService->allForSelect(),
        ];
    }
}
