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
use Modules\PkgApprentissage\Models\EtatRealisationCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationModule;
use Modules\PkgApprentissage\Models\EtatRealisationUa;
use Modules\PkgApprentissage\Services\RealisationCompetenceService;
use Modules\PkgApprentissage\Services\RealisationModuleService;
use Modules\PkgApprentissage\Services\RealisationUaPrototypeService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\CompetenceService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationProjet\Services\EquipeProjetService;
use Modules\PkgFormation\Services\ModuleService;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Services\AffectationQcmProjetService;
use Modules\PkgQcm\Services\PropositionReponseService;
use Modules\PkgQcm\Services\QcmService;
use Modules\PkgQcm\Services\QuestionService;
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
    protected CompetenceService $competenceService;
    protected RealisationModuleService $realisationModuleService;
    protected MicroCompetenceService $microCompetenceService;
    protected RealisationCompetenceService $realisationCompetenceService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected SeanceFormationService $seanceFormationService;
    protected RealisationTacheService $realisationTacheService;
    protected ModuleService $moduleService;
    protected AffectationQcmProjetService $affectationQcmProjetService;
    protected QcmService $qcmService;
    protected QuestionService $questionService;
    protected PropositionReponseService $propositionReponseService;
    protected RealisationUaPrototypeService $realisationUaPrototypeService;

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
        CompetenceService $competenceService,
        RealisationModuleService $realisationModuleService,
        MicroCompetenceService $microCompetenceService,
        RealisationCompetenceService $realisationCompetenceService,
        UniteApprentissageService $uniteApprentissageService,
        SeanceFormationService $seanceFormationService,
        RealisationTacheService $realisationTacheService,
        ModuleService $moduleService,
        AffectationQcmProjetService $affectationQcmProjetService,
        QcmService $qcmService,
        QuestionService $questionService,
        PropositionReponseService $propositionReponseService,
        RealisationUaPrototypeService $realisationUaPrototypeService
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
        $this->competenceService = $competenceService;
        $this->realisationModuleService = $realisationModuleService;
        $this->microCompetenceService = $microCompetenceService;
        $this->realisationCompetenceService = $realisationCompetenceService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->seanceFormationService = $seanceFormationService;
        $this->realisationTacheService = $realisationTacheService;
        $this->moduleService = $moduleService;
        $this->affectationQcmProjetService = $affectationQcmProjetService;
        $this->qcmService = $qcmService;
        $this->questionService = $questionService;
        $this->propositionReponseService = $propositionReponseService;
        $this->realisationUaPrototypeService = $realisationUaPrototypeService;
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
            'competences' => $this->competenceService->allForSelect(),
            'realisationModules' => $this->realisationModuleService->allForSelect(),
            'etatRealisationCompetences' => EtatRealisationCompetence::with('sysColor')->orderBy('ordre')->get(),
            'realisationCompetencePermissions' => $this->buildEntityPermissions('realisationCompetence'),
            'microCompetences' => $this->microCompetenceService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatRealisationMicroCompetences' => EtatRealisationMicroCompetence::with('sysColor')->orderBy('ordre')->get(),
            'realisationMicroCompetencePermissions' => $this->buildEntityPermissions('realisationMicroCompetence'),
            'realisationCompetences' => $this->realisationCompetenceService->allForSelect(),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'etatRealisationUas' => EtatRealisationUa::with('sysColor')->orderBy('ordre')->get(),
            'realisationUaPermissions' => $this->buildEntityPermissions('realisationUa'),
            'seanceFormations' => $this->seanceFormationService->allForSelect(),
            'presencePermissions' => $this->buildEntityPermissions('presence'),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'ancienEtatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'presenceTacheAbsencePermissions' => $this->buildEntityPermissions('presenceTacheAbsence'),
            'modules' => $this->moduleService->allForSelect(),
            'etatRealisationModules' => EtatRealisationModule::with('sysColor')->orderBy('ordre')->get(),
            'realisationModulePermissions' => $this->buildEntityPermissions('realisationModule'),
            'affectationQcmProjets' => $this->affectationQcmProjetService->allForSelect(),
            'qcms' => $this->qcmService->allForSelect(),
            'etatRealisationQcms' => EtatRealisationQcm::with('sysColor')->get(),
            'realisationQcmPermissions' => $this->buildEntityPermissions('realisationQcm'),
            'questions' => $this->questionService->allForSelect(),
            'propositionReponses' => $this->propositionReponseService->allForSelect(),
            'realisationUaPrototypes' => $this->realisationUaPrototypeService->allForSelect(),
            'reponseQcmPermissions' => $this->buildEntityPermissions('reponseQcm'),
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
