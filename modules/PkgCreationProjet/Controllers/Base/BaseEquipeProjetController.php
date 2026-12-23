<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgCreationProjet\App\Exports\EquipeProjetExport;
use Modules\PkgCreationProjet\App\Imports\EquipeProjetImport;
use Modules\PkgCreationProjet\App\Requests\EquipeProjetRequest;
use Modules\PkgCreationProjet\Services\EquipeProjetService;
use Modules\PkgCreationProjet\Services\ProjetService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EquipeProjet.
 *
 * @gapp-version V3
 */
class BaseEquipeProjetController extends CrudController
{
    protected string $entitySlug = 'equipeProjet';
    protected string $viewPrefix = 'PkgCreationProjet::equipeProjet';
    protected string $routePrefix = 'equipeProjets';
    protected string $bulkIdsKey = 'equipeProjet_ids';
    protected string $formRequestClass = EquipeProjetRequest::class;
    protected string $singularTranslationKey = 'PkgCreationProjet::equipeProjet.singular';
    protected string $pluralTranslationKey = 'PkgCreationProjet::equipeProjet.plural';

    protected array $filterableFields = ['sys_color_id', 'projet_id'];
    protected array $nullableFields = ['description', 'sys_color_id'];
    protected array $defaultFormValues = [
        'nom' => '',
        'apprenants' => [],
        'description' => '',
        'sys_color_id' => '',
        'projet_id' => '',
    ];

    protected ?string $exportClass = EquipeProjetExport::class;
    protected ?string $importClass = EquipeProjetImport::class;

    protected EquipeProjetService $equipeProjetService;
    protected ApprenantService $apprenantService;
    protected SysColorService $sysColorService;
    protected ProjetService $projetService;

    /**
     * Initialise les services nécessaires à l'entité EquipeProjet et à ses sélecteurs relationnels.
     */
    public function __construct(
        EquipeProjetService $equipeProjetService,
        ApprenantService $apprenantService,
        SysColorService $sysColorService,
        ProjetService $projetService
    ) {
        parent::__construct();
        $this->service = $equipeProjetService;
        $this->equipeProjetService = $equipeProjetService;
        $this->apprenantService = $apprenantService;
        $this->sysColorService = $sysColorService;
        $this->projetService = $projetService;
    }

    /**
     * Crée un(e) equipeProjet validé(e) par `EquipeProjetRequest` via `CrudController::handleStore()`.
     */
    public function store(EquipeProjetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) equipeProjet validé(e) par `EquipeProjetRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EquipeProjetRequest $request, string $id)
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
            'sysColors' => $this->sysColorService->all(),
            'projets' => $this->projetService->all(),
            'apprenants' => $this->apprenantService->all(),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->equipeProjetService->getRelationsSummary($item);
    }
}
