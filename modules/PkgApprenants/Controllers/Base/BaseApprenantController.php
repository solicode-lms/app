<?php
// Gapp v3



namespace Modules\PkgApprenants\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgApprenants\App\Exports\ApprenantExport;
use Modules\PkgApprenants\App\Imports\ApprenantImport;
use Modules\PkgApprenants\App\Requests\ApprenantRequest;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgApprenants\Services\NationaliteService;
use Modules\PkgApprenants\Services\NiveauxScolaireService;
use Modules\PkgApprenants\Services\SousGroupeService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationProjet\Services\EquipeProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Apprenant.
 *
 * @gapp-version V3
 */
class BaseApprenantController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'apprenant';
    protected string $viewPrefix = 'PkgApprenants::apprenant';
    protected string $routePrefix = 'apprenants';
    protected string $bulkIdsKey = 'apprenant_ids';
    protected string $formRequestClass = ApprenantRequest::class;
    protected string $singularTranslationKey = 'PkgApprenants::apprenant.singular';
    protected string $pluralTranslationKey = 'PkgApprenants::apprenant.plural';

    protected array $filterableFields = ['groupe_id', 'actif', 'nationalite_id', 'niveaux_scolaire_id', 'user_id'];
    protected array $nullableFields = ['cin', 'date_naissance', 'nationalite_id', 'lieu_naissance', 'niveaux_scolaire_id', 'user_id', 'date_inscription'];
    protected array $booleanFields = ['actif'];
    protected array $defaultFormValues = [
        'nom' => '',
        'nom_arab' => '',
        'prenom' => '',
        'prenom_arab' => '',
        'cin' => '',
        'date_naissance' => '',
        'sexe' => '',
        'nationalite_id' => '',
        'lieu_naissance' => '',
        'niveaux_scolaire_id' => '',
        'tele_num' => '',
        'user_id' => '',
        'equipeProjets' => [],
        'sousGroupes' => [],
        'matricule' => '',
        'groupes' => [],
        'date_inscription' => '',
        'actif' => false,
    ];

    protected ?string $exportClass = ApprenantExport::class;
    protected ?string $importClass = ApprenantImport::class;

    protected ApprenantService $apprenantService;
    protected NationaliteService $nationaliteService;
    protected NiveauxScolaireService $niveauxScolaireService;
    protected UserService $userService;
    protected EquipeProjetService $equipeProjetService;
    protected SousGroupeService $sousGroupeService;
    protected GroupeService $groupeService;
    protected SeanceFormationService $seanceFormationService;
    protected RealisationTacheService $realisationTacheService;

    /**
     * Initialise les services nécessaires à l'entité Apprenant et à ses sélecteurs relationnels.
     */
    public function __construct(
        ApprenantService $apprenantService,
        NationaliteService $nationaliteService,
        NiveauxScolaireService $niveauxScolaireService,
        UserService $userService,
        EquipeProjetService $equipeProjetService,
        SousGroupeService $sousGroupeService,
        GroupeService $groupeService,
        SeanceFormationService $seanceFormationService,
        RealisationTacheService $realisationTacheService
    ) {
        parent::__construct();
        $this->service = $apprenantService;
        $this->apprenantService = $apprenantService;
        $this->nationaliteService = $nationaliteService;
        $this->niveauxScolaireService = $niveauxScolaireService;
        $this->userService = $userService;
        $this->equipeProjetService = $equipeProjetService;
        $this->sousGroupeService = $sousGroupeService;
        $this->groupeService = $groupeService;
        $this->seanceFormationService = $seanceFormationService;
        $this->realisationTacheService = $realisationTacheService;
    }

    /**
     * Crée un(e) apprenant validé(e) par `ApprenantRequest` via `CrudController::handleStore()`.
     */
    public function store(ApprenantRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) apprenant validé(e) par `ApprenantRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ApprenantRequest $request, string $id)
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
            'nationalites' => $this->nationaliteService->allForSelect(),
            'niveauxScolaires' => $this->niveauxScolaireService->allForSelect(),
            'users' => $this->userService->allForSelect(),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'sousGroupes' => $this->sousGroupeService->allForSelect(),
            'groupes' => $this->groupeService->allForSelect(),
            'seanceFormations' => $this->seanceFormationService->allForSelect(),
            'presencePermissions' => $this->buildEntityPermissions('presence'),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'ancienEtatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'presenceTacheAbsencePermissions' => $this->buildEntityPermissions('presenceTacheAbsence'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->apprenantService->getRelationsSummary($item);
    }

    public function initPassword(Request $request, string $id)
    {
        $this->apprenantService->initPassword($id);
        if ($request->ajax()) {
            return JsonResponseHelper::success('Le mot de passe a été modifier avec succès');
        }
        return redirect()->route('apprenants.index')->with(
            'success',
            'Le mot de passe a été modifier avec succès'
        );
    }
}
