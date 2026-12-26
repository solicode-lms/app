<?php
// Gapp v3



namespace Modules\PkgApprenants\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\App\Exports\NationaliteExport;
use Modules\PkgApprenants\App\Imports\NationaliteImport;
use Modules\PkgApprenants\App\Requests\NationaliteRequest;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgApprenants\Services\NationaliteService;
use Modules\PkgApprenants\Services\NiveauxScolaireService;
use Modules\PkgApprenants\Services\SousGroupeService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCreationProjet\Models\EquipeProjet;

/**
 * Contrôleur de base généré par Gapp pour l'entité Nationalite.
 *
 * @gapp-version V3
 */
class BaseNationaliteController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'nationalite';
    protected string $viewPrefix = 'PkgApprenants::nationalite';
    protected string $routePrefix = 'nationalites';
    protected string $bulkIdsKey = 'nationalite_ids';
    protected string $formRequestClass = NationaliteRequest::class;
    protected string $singularTranslationKey = 'PkgApprenants::nationalite.singular';
    protected string $pluralTranslationKey = 'PkgApprenants::nationalite.plural';

    protected array $nullableFields = ['nom', 'description'];
    protected array $defaultFormValues = [
        'code' => '',
        'nom' => '',
        'description' => '',
    ];

    protected ?string $exportClass = NationaliteExport::class;
    protected ?string $importClass = NationaliteImport::class;

    protected NationaliteService $nationaliteService;
    protected NiveauxScolaireService $niveauxScolaireService;
    protected UserService $userService;
    protected SousGroupeService $sousGroupeService;
    protected GroupeService $groupeService;

    /**
     * Initialise les services nécessaires à l'entité Nationalite et à ses sélecteurs relationnels.
     */
    public function __construct(
        NationaliteService $nationaliteService,
        NiveauxScolaireService $niveauxScolaireService,
        UserService $userService,
        SousGroupeService $sousGroupeService,
        GroupeService $groupeService
    ) {
        parent::__construct();
        $this->service = $nationaliteService;
        $this->nationaliteService = $nationaliteService;
        $this->niveauxScolaireService = $niveauxScolaireService;
        $this->userService = $userService;
        $this->sousGroupeService = $sousGroupeService;
        $this->groupeService = $groupeService;
    }

    /**
     * Crée un(e) nationalite validé(e) par `NationaliteRequest` via `CrudController::handleStore()`.
     */
    public function store(NationaliteRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) nationalite validé(e) par `NationaliteRequest` via `CrudController::handleUpdate()`.
     */
    public function update(NationaliteRequest $request, string $id)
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
            'nationalites' => $this->nationaliteService->all(),
            'niveauxScolaires' => $this->niveauxScolaireService->all(),
            'users' => $this->userService->all(),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'sousGroupes' => $this->sousGroupeService->all(),
            'groupes' => $this->groupeService->all(),
            'apprenantPermissions' => $this->buildEntityPermissions('apprenant'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->nationaliteService->getRelationsSummary($item);
    }
}
