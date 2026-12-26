<?php
// Gapp v3



namespace Modules\PkgWidgets\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgWidgets\App\Exports\WidgetUtilisateurExport;
use Modules\PkgWidgets\App\Imports\WidgetUtilisateurImport;
use Modules\PkgWidgets\App\Requests\WidgetUtilisateurRequest;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Services\WidgetUtilisateurService;

/**
 * Contrôleur de base généré par Gapp pour l'entité WidgetUtilisateur.
 *
 * @gapp-version V3
 */
class BaseWidgetUtilisateurController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'widgetUtilisateur';
    protected string $viewPrefix = 'PkgWidgets::widgetUtilisateur';
    protected string $routePrefix = 'widgetUtilisateurs';
    protected string $bulkIdsKey = 'widgetUtilisateur_ids';
    protected string $formRequestClass = WidgetUtilisateurRequest::class;
    protected string $singularTranslationKey = 'PkgWidgets::widgetUtilisateur.singular';
    protected string $pluralTranslationKey = 'PkgWidgets::widgetUtilisateur.plural';

    protected array $filterableFields = ['user_id', 'visible'];
    protected array $nullableFields = ['parametres'];
    protected array $booleanFields = ['visible', 'is_expanded'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'user_id' => '',
        'widget_id' => '',
        'visible' => false,
        'is_expanded' => false,
        'parametres' => '',
    ];

    protected ?string $exportClass = WidgetUtilisateurExport::class;
    protected ?string $importClass = WidgetUtilisateurImport::class;

    protected WidgetUtilisateurService $widgetUtilisateurService;
    protected UserService $userService;
    protected WidgetService $widgetService;

    /**
     * Initialise les services nécessaires à l'entité WidgetUtilisateur et à ses sélecteurs relationnels.
     */
    public function __construct(
        WidgetUtilisateurService $widgetUtilisateurService,
        UserService $userService,
        WidgetService $widgetService
    ) {
        parent::__construct();
        $this->service = $widgetUtilisateurService;
        $this->widgetUtilisateurService = $widgetUtilisateurService;
        $this->userService = $userService;
        $this->widgetService = $widgetService;
    }

    /**
     * Crée un(e) widgetUtilisateur validé(e) par `WidgetUtilisateurRequest` via `CrudController::handleStore()`.
     */
    public function store(WidgetUtilisateurRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) widgetUtilisateur validé(e) par `WidgetUtilisateurRequest` via `CrudController::handleUpdate()`.
     */
    public function update(WidgetUtilisateurRequest $request, string $id)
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
            'users' => $this->userService->allForSelect(),
            'widgets' => Widget::with('sysColor')->orderBy('ordre')->get(),
        ];
    }
}
