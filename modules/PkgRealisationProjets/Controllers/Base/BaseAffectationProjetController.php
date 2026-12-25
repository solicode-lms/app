<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationProjets\App\Exports\AffectationProjetExport;
use Modules\PkgRealisationProjets\App\Imports\AffectationProjetImport;
use Modules\PkgRealisationProjets\App\Requests\AffectationProjetRequest;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité AffectationProjet.
 *
 * @gapp-version V3
 */
class BaseAffectationProjetController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'affectationProjet';
    protected string $viewPrefix = 'PkgRealisationProjets::affectationProjet';
    protected string $routePrefix = 'affectationProjets';
    protected string $bulkIdsKey = 'affectationProjet_ids';
    protected string $formRequestClass = AffectationProjetRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationProjets::affectationProjet.singular';
    protected string $pluralTranslationKey = 'PkgRealisationProjets::affectationProjet.plural';

    protected array $filterableFields = ['projet_id', 'groupe_id', 'annee_formation_id'];
    protected array $nullableFields = ['date_fin', 'echelle_note_cible', 'description'];
    protected array $booleanFields = ['is_formateur_evaluateur'];
    protected array $defaultFormValues = [
        'projet_id' => '',
        'groupe_id' => '',
        'annee_formation_id' => '',
        'date_debut' => '',
        'date_fin' => '',
        'seuil_blocage_minutes' => '',
        'seuil_live_coding' => '',
        'echelle_note_cible' => '',
        'evaluateurs' => [],
        'description' => '',
    ];

    protected ?string $exportClass = AffectationProjetExport::class;
    protected ?string $importClass = AffectationProjetImport::class;

    protected AffectationProjetService $affectationProjetService;
    protected ProjetService $projetService;
    protected GroupeService $groupeService;
    protected AnneeFormationService $anneeFormationService;
    protected EvaluateurService $evaluateurService;
    protected ApprenantService $apprenantService;
    protected LivrableService $livrableService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheService $tacheService;
    protected TacheAffectationService $tacheAffectationService;
    protected RealisationTacheService $realisationTacheService;
    protected UserService $userService;
    protected PresenceService $presenceService;
    protected FormateurService $formateurService;

    /**
     * Initialise les services nécessaires à l'entité AffectationProjet et à ses sélecteurs relationnels.
     */
    public function __construct(
        AffectationProjetService $affectationProjetService,
        ProjetService $projetService,
        GroupeService $groupeService,
        AnneeFormationService $anneeFormationService,
        EvaluateurService $evaluateurService,
        ApprenantService $apprenantService,
        LivrableService $livrableService,
        RealisationProjetService $realisationProjetService,
        TacheService $tacheService,
        TacheAffectationService $tacheAffectationService,
        RealisationTacheService $realisationTacheService,
        UserService $userService,
        PresenceService $presenceService,
        FormateurService $formateurService
    ) {
        parent::__construct();
        $this->service = $affectationProjetService;
        $this->affectationProjetService = $affectationProjetService;
        $this->projetService = $projetService;
        $this->groupeService = $groupeService;
        $this->anneeFormationService = $anneeFormationService;
        $this->evaluateurService = $evaluateurService;
        $this->apprenantService = $apprenantService;
        $this->livrableService = $livrableService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheService = $tacheService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->realisationTacheService = $realisationTacheService;
        $this->userService = $userService;
        $this->presenceService = $presenceService;
        $this->formateurService = $formateurService;
    }

    /**
     * Crée un(e) affectationProjet validé(e) par `AffectationProjetRequest` via `CrudController::handleStore()`.
     */
    public function store(AffectationProjetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) affectationProjet validé(e) par `AffectationProjetRequest` via `CrudController::handleUpdate()`.
     */
    public function update(AffectationProjetRequest $request, string $id)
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
            'projets' => $this->projetService->all(),
            'groupes' => $this->groupeService->all(),
            'anneeFormations' => $this->anneeFormationService->all(),
            'evaluateurs' => $this->evaluateurService->all(),
            'affectationProjets' => $this->affectationProjetService->all(),
            'apprenants' => $this->apprenantService->all(),
            'etatsRealisationProjets' => EtatsRealisationProjet::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjetPermissions' => $this->buildEntityPermissions('realisationProjet'),
            'livrables' => $this->livrableService->all(),
            'realisationProjets' => $this->realisationProjetService->all(),
            'livrablesRealisationPermissions' => $this->buildEntityPermissions('livrablesRealisation'),
            'taches' => $this->tacheService->all(),
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'tacheAffectations' => $this->tacheAffectationService->all(),
            'realisationTachePermissions' => $this->buildEntityPermissions('realisationTache'),
            'realisationTaches' => $this->realisationTacheService->all(),
            'users' => $this->userService->all(),
            'historiqueRealisationTachePermissions' => $this->buildEntityPermissions('historiqueRealisationTache'),
            'liveCodingPermissions' => $this->buildEntityPermissions('liveCoding'),
            'presences' => $this->presenceService->all(),
            'ancienEtatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'presenceTacheAbsencePermissions' => $this->buildEntityPermissions('presenceTacheAbsence'),
            'revisionTachePermissions' => $this->buildEntityPermissions('revisionTache'),
            'formateurs' => $this->formateurService->all(),
            'suiviAccompagnementPermissions' => $this->buildEntityPermissions('suiviAccompagnement'),
            'tacheAffectationPermissions' => $this->buildEntityPermissions('tacheAffectation'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->affectationProjetService->getRelationsSummary($item);
    }

    public function exportPV(Request $request, string $id)
    {
        $this->affectationProjetService->exportPV($id);
        if ($request->ajax()) {
            return JsonResponseHelper::success('Le fichier Excel a été généré avec succès');
        }
        return redirect()->route('affectationProjets.index')->with(
            'success',
            'Le fichier Excel a été généré avec succès'
        );
    }
}
