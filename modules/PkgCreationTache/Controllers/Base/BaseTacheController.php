<?php
// Gapp v3



namespace Modules\PkgCreationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationProjet\Services\EquipeProjetService;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\App\Exports\TacheExport;
use Modules\PkgCreationTache\App\Imports\TacheImport;
use Modules\PkgCreationTache\App\Requests\TacheRequest;
use Modules\PkgCreationTache\Services\PhaseProjetService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Tache.
 *
 * @gapp-version V3
 */
class BaseTacheController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'tache';
    protected string $viewPrefix = 'PkgCreationTache::tache';
    protected string $routePrefix = 'taches';
    protected string $bulkIdsKey = 'tache_ids';
    protected string $formRequestClass = TacheRequest::class;
    protected string $singularTranslationKey = 'PkgCreationTache::tache.singular';
    protected string $pluralTranslationKey = 'PkgCreationTache::tache.plural';

    protected array $filterableFields = ['equipe_projet_id', 'phase_evaluation_id', 'projet_id', 'phase_projet_id', 'mobilisation_ua_id', 'projet_origine_note_id'];
    protected array $nullableFields = ['ordre', 'priorite', 'description', 'dateDebut', 'dateFin', 'note', 'equipe_projet_id', 'phase_evaluation_id', 'chapitre_id', 'seuil_live_coding', 'mobilisation_ua_id', 'projet_origine_note_id'];
    protected array $booleanFields = ['is_live_coding_task'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'priorite' => '',
        'titre' => '',
        'projet_id' => '',
        'description' => '',
        'dateDebut' => '',
        'dateFin' => '',
        'note' => '',
        'equipe_projet_id' => '',
        'is_live_coding_task' => false,
        'phase_evaluation_id' => '',
        'chapitre_id' => '',
        'seuil_live_coding' => '',
        'livrables' => [],
        'mobilisation_ua_id' => '',
        'projet_origine_note_id' => '',
    ];

    protected ?string $exportClass = TacheExport::class;
    protected ?string $importClass = TacheImport::class;

    protected TacheService $tacheService;
    protected ProjetService $projetService;
    protected EquipeProjetService $equipeProjetService;
    protected PhaseProjetService $phaseProjetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected LivrableService $livrableService;
    protected MobilisationUaService $mobilisationUaService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheAffectationService $tacheAffectationService;
    protected RealisationTacheService $realisationTacheService;
    protected UserService $userService;
    protected PresenceService $presenceService;
    protected FormateurService $formateurService;
    protected AffectationProjetService $affectationProjetService;

    /**
     * Initialise les services nécessaires à l'entité Tache et à ses sélecteurs relationnels.
     */
    public function __construct(
        TacheService $tacheService,
        ProjetService $projetService,
        EquipeProjetService $equipeProjetService,
        PhaseProjetService $phaseProjetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        LivrableService $livrableService,
        MobilisationUaService $mobilisationUaService,
        RealisationProjetService $realisationProjetService,
        TacheAffectationService $tacheAffectationService,
        RealisationTacheService $realisationTacheService,
        UserService $userService,
        PresenceService $presenceService,
        FormateurService $formateurService,
        AffectationProjetService $affectationProjetService
    ) {
        parent::__construct();
        $this->service = $tacheService;
        $this->tacheService = $tacheService;
        $this->projetService = $projetService;
        $this->equipeProjetService = $equipeProjetService;
        $this->phaseProjetService = $phaseProjetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->livrableService = $livrableService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->realisationTacheService = $realisationTacheService;
        $this->userService = $userService;
        $this->presenceService = $presenceService;
        $this->formateurService = $formateurService;
        $this->affectationProjetService = $affectationProjetService;
    }

    /**
     * Crée un(e) tache validé(e) par `TacheRequest` via `CrudController::handleStore()`.
     */
    public function store(TacheRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) tache validé(e) par `TacheRequest` via `CrudController::handleUpdate()`.
     */
    public function update(TacheRequest $request, string $id)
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
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'phaseProjets' => $this->phaseProjetService->all(),
            'phaseEvaluations' => $this->phaseEvaluationService->all(),
            'chapitres' => $this->chapitreService->all(),
            'mobilisationUas' => $this->mobilisationUaService->all(),
            'projetOrigineNotes' => $this->projetService->all(),
            'livrables' => $this->livrableService->all(),
            'taches' => $this->tacheService->all(),
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjets' => $this->realisationProjetService->all(),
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
            'affectationProjets' => $this->affectationProjetService->all(),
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
        return $this->tacheService->getRelationsSummary($item);
    }
}
