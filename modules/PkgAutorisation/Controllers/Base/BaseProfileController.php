<?php
// Gapp v3



namespace Modules\PkgAutorisation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\App\Exports\ProfileExport;
use Modules\PkgAutorisation\App\Imports\ProfileImport;
use Modules\PkgAutorisation\App\Requests\ProfileRequest;
use Modules\PkgAutorisation\Services\ProfileService;
use Modules\PkgAutorisation\Services\UserService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Profile.
 *
 * @gapp-version V3
 */
class BaseProfileController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'profile';
    protected string $viewPrefix = 'PkgAutorisation::profile';
    protected string $routePrefix = 'profiles';
    protected string $bulkIdsKey = 'profile_ids';
    protected string $formRequestClass = ProfileRequest::class;
    protected string $singularTranslationKey = 'PkgAutorisation::profile.singular';
    protected string $pluralTranslationKey = 'PkgAutorisation::profile.plural';

    protected array $filterableFields = ['user_id'];
    protected array $nullableFields = ['phone'];
    protected array $defaultFormValues = [
        'old_password' => '',
        'password' => '',
        'user_id' => '',
        'phone' => '',
    ];

    protected ?string $exportClass = ProfileExport::class;
    protected ?string $importClass = ProfileImport::class;

    protected ProfileService $profileService;
    protected UserService $userService;

    /**
     * Initialise les services nécessaires à l'entité Profile et à ses sélecteurs relationnels.
     */
    public function __construct(
        ProfileService $profileService,
        UserService $userService
    ) {
        parent::__construct();
        $this->service = $profileService;
        $this->profileService = $profileService;
        $this->userService = $userService;
    }

    /**
     * Crée un(e) profile validé(e) par `ProfileRequest` via `CrudController::handleStore()`.
     */
    public function store(ProfileRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) profile validé(e) par `ProfileRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ProfileRequest $request, string $id)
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
            'users' => $this->userService->all(),
        ];
    }
}
