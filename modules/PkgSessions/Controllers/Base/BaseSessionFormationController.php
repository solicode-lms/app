<?php
// Gapp v3



namespace Modules\PkgSessions\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgSessions\App\Exports\SessionFormationExport;
use Modules\PkgSessions\App\Imports\SessionFormationImport;
use Modules\PkgSessions\App\Requests\SessionFormationRequest;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité SessionFormation.
 *
 * @gapp-version V3
 */
class BaseSessionFormationController extends CrudController
{
    protected string $entitySlug = 'sessionFormation';
    protected string $viewPrefix = 'PkgSessions::sessionFormation';
    protected string $routePrefix = 'sessionFormations';
    protected string $bulkIdsKey = 'sessionFormation_ids';
    protected string $formRequestClass = SessionFormationRequest::class;
    protected string $singularTranslationKey = 'PkgSessions::sessionFormation.singular';
    protected string $pluralTranslationKey = 'PkgSessions::sessionFormation.plural';

    protected array $filterableFields = ['filiere_id', 'annee_formation_id'];
    protected array $nullableFields = ['code', 'thematique', 'filiere_id', 'contraintes_prototype', 'contraintes_projet', 'remarques', 'date_debut', 'date_fin', 'jour_feries_vacances', 'annee_formation_id'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'titre' => '',
        'code' => '',
        'thematique' => '',
        'filiere_id' => '',
        'objectifs_pedagogique' => '',
        'titre_prototype' => '',
        'description_prototype' => '',
        'contraintes_prototype' => '',
        'titre_projet' => '',
        'description_projet' => '',
        'contraintes_projet' => '',
        'remarques' => '',
        'date_debut' => '',
        'date_fin' => '',
        'jour_feries_vacances' => '',
        'annee_formation_id' => '',
    ];

    protected ?string $exportClass = SessionFormationExport::class;
    protected ?string $importClass = SessionFormationImport::class;

    protected SessionFormationService $sessionFormationService;
    protected FiliereService $filiereService;
    protected AnneeFormationService $anneeFormationService;
    protected UniteApprentissageService $uniteApprentissageService;

    /**
     * Initialise les services nécessaires à l'entité SessionFormation et à ses sélecteurs relationnels.
     */
    public function __construct(
        SessionFormationService $sessionFormationService,
        FiliereService $filiereService,
        AnneeFormationService $anneeFormationService,
        UniteApprentissageService $uniteApprentissageService
    ) {
        parent::__construct();
        $this->service = $sessionFormationService;
        $this->sessionFormationService = $sessionFormationService;
        $this->filiereService = $filiereService;
        $this->anneeFormationService = $anneeFormationService;
        $this->uniteApprentissageService = $uniteApprentissageService;
    }

    /**
     * Crée un(e) sessionFormation validé(e) par `SessionFormationRequest` via `CrudController::handleStore()`.
     */
    public function store(SessionFormationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) sessionFormation validé(e) par `SessionFormationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(SessionFormationRequest $request, string $id)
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
            'filieres' => $this->filiereService->all(),
            'anneeFormations' => $this->anneeFormationService->all(),
            'uniteApprentissages' => $this->uniteApprentissageService->all(),
            'sessionFormations' => $this->sessionFormationService->all(),
            'alignementUaPermissions' => $this->buildEntityPermissions('alignementUa'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->sessionFormationService->getRelationsSummary($item);
    }

    public function add_projet(Request $request, string $id)
    {
        $this->sessionFormationService->add_projet($id);
        if ($request->ajax()) {
            return JsonResponseHelper::success('Le projet a été ajouté avec succès');
        }
        return redirect()->route('sessionFormations.index')->with(
            'success',
            'Le projet a été ajouté avec succès'
        );
    }
}
