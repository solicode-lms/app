<?php
// Gapp v3



namespace Modules\PkgApprenants\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\App\Exports\NiveauxScolaireExport;
use Modules\PkgApprenants\App\Imports\NiveauxScolaireImport;
use Modules\PkgApprenants\App\Requests\NiveauxScolaireRequest;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgApprenants\Services\NationaliteService;
use Modules\PkgApprenants\Services\NiveauxScolaireService;
use Modules\PkgApprenants\Services\SousGroupeService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCreationProjet\Models\EquipeProjet;

/**
 * Contrôleur de base généré par Gapp pour l'entité NiveauxScolaire.
 *
 * @gapp-version V3
 */
class BaseNiveauxScolaireController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'niveauxScolaire';
    protected string $viewPrefix = 'PkgApprenants::niveauxScolaire';
    protected string $routePrefix = 'niveauxScolaires';
    protected string $bulkIdsKey = 'niveauxScolaire_ids';
    protected string $formRequestClass = NiveauxScolaireRequest::class;
    protected string $singularTranslationKey = 'PkgApprenants::niveauxScolaire.singular';
    protected string $pluralTranslationKey = 'PkgApprenants::niveauxScolaire.plural';

    protected array $nullableFields = ['nom', 'description'];
    protected array $defaultFormValues = [
        'code' => '',
        'nom' => '',
        'description' => '',
    ];

    protected ?string $exportClass = NiveauxScolaireExport::class;
    protected ?string $importClass = NiveauxScolaireImport::class;

    protected NiveauxScolaireService $niveauxScolaireService;
    protected NationaliteService $nationaliteService;
    protected UserService $userService;
    protected SousGroupeService $sousGroupeService;
    protected GroupeService $groupeService;

    /**
     * Initialise les services nécessaires à l'entité NiveauxScolaire et à ses sélecteurs relationnels.
     */
    public function __construct(
        NiveauxScolaireService $niveauxScolaireService,
        NationaliteService $nationaliteService,
        UserService $userService,
        SousGroupeService $sousGroupeService,
        GroupeService $groupeService
    ) {
        parent::__construct();
        $this->service = $niveauxScolaireService;
        $this->niveauxScolaireService = $niveauxScolaireService;
        $this->nationaliteService = $nationaliteService;
        $this->userService = $userService;
        $this->sousGroupeService = $sousGroupeService;
        $this->groupeService = $groupeService;
    }

    /**
     * Crée un(e) niveauxScolaire validé(e) par `NiveauxScolaireRequest` via `CrudController::handleStore()`.
     */
    public function store(NiveauxScolaireRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) niveauxScolaire validé(e) par `NiveauxScolaireRequest` via `CrudController::handleUpdate()`.
     */
    public function update(NiveauxScolaireRequest $request, string $id)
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
        return $this->niveauxScolaireService->getRelationsSummary($item);
    }
}
