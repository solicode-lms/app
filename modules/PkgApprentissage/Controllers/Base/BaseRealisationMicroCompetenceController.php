<?php
// Gapp v3



namespace Modules\PkgApprentissage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprentissage\App\Exports\RealisationMicroCompetenceExport;
use Modules\PkgApprentissage\App\Imports\RealisationMicroCompetenceImport;
use Modules\PkgApprentissage\App\Requests\RealisationMicroCompetenceRequest;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationUa;
use Modules\PkgApprentissage\Services\EtatRealisationMicroCompetenceService;
use Modules\PkgApprentissage\Services\RealisationCompetenceService;
use Modules\PkgApprentissage\Services\RealisationMicroCompetenceService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgQcm\Services\ReponseQcmService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationMicroCompetence.
 *
 * @gapp-version V3
 */
class BaseRealisationMicroCompetenceController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'realisationMicroCompetence';
    protected string $viewPrefix = 'PkgApprentissage::realisationMicroCompetence';
    protected string $routePrefix = 'realisationMicroCompetences';
    protected string $bulkIdsKey = 'realisationMicroCompetence_ids';
    protected string $formRequestClass = RealisationMicroCompetenceRequest::class;
    protected string $singularTranslationKey = 'PkgApprentissage::realisationMicroCompetence.singular';
    protected string $pluralTranslationKey = 'PkgApprentissage::realisationMicroCompetence.plural';

    protected array $filterableFields = ['micro_competence_id', 'apprenant_id', 'etat_realisation_micro_competence_id', 'realisation_competence_id'];
    protected array $nullableFields = ['etat_realisation_micro_competence_id', 'lien_livrable'];
    protected array $defaultFormValues = [
        'micro_competence_id' => '',
        'apprenant_id' => '',
        'etat_realisation_micro_competence_id' => '',
        'bareme_non_evalue_cache' => '',
        'lien_livrable' => '',
        'pourcentage_non_valide_cache' => '',
    ];

    protected ?string $exportClass = RealisationMicroCompetenceExport::class;
    protected ?string $importClass = RealisationMicroCompetenceImport::class;

    protected RealisationMicroCompetenceService $realisationMicroCompetenceService;
    protected MicroCompetenceService $microCompetenceService;
    protected ApprenantService $apprenantService;
    protected EtatRealisationMicroCompetenceService $etatRealisationMicroCompetenceService;
    protected RealisationCompetenceService $realisationCompetenceService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected ChapitreService $chapitreService;
    protected RealisationTacheService $realisationTacheService;
    protected ReponseQcmService $reponseQcmService;

    /**
     * Initialise les services nécessaires à l'entité RealisationMicroCompetence et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationMicroCompetenceService $realisationMicroCompetenceService,
        MicroCompetenceService $microCompetenceService,
        ApprenantService $apprenantService,
        EtatRealisationMicroCompetenceService $etatRealisationMicroCompetenceService,
        RealisationCompetenceService $realisationCompetenceService,
        UniteApprentissageService $uniteApprentissageService,
        ChapitreService $chapitreService,
        RealisationTacheService $realisationTacheService,
        ReponseQcmService $reponseQcmService
    ) {
        parent::__construct();
        $this->service = $realisationMicroCompetenceService;
        $this->realisationMicroCompetenceService = $realisationMicroCompetenceService;
        $this->microCompetenceService = $microCompetenceService;
        $this->apprenantService = $apprenantService;
        $this->etatRealisationMicroCompetenceService = $etatRealisationMicroCompetenceService;
        $this->realisationCompetenceService = $realisationCompetenceService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->chapitreService = $chapitreService;
        $this->realisationTacheService = $realisationTacheService;
        $this->reponseQcmService = $reponseQcmService;
    }

    /**
     * Crée un(e) realisationMicroCompetence validé(e) par `RealisationMicroCompetenceRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationMicroCompetenceRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationMicroCompetence validé(e) par `RealisationMicroCompetenceRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationMicroCompetenceRequest $request, string $id)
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
            'microCompetences' => $this->microCompetenceService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatRealisationMicroCompetences' => EtatRealisationMicroCompetence::with('sysColor')->orderBy('ordre')->get(),
            'realisationCompetences' => $this->realisationCompetenceService->allForSelect(),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'etatRealisationUas' => EtatRealisationUa::with('sysColor')->orderBy('ordre')->get(),
            'realisationUaPermissions' => $this->buildEntityPermissions('realisationUa'),
            'chapitres' => $this->chapitreService->allForSelect(),
            'etatRealisationChapitres' => EtatRealisationChapitre::with('sysColor')->orderBy('ordre')->get(),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'realisationChapitrePermissions' => $this->buildEntityPermissions('realisationChapitre'),
            'realisationUaProjetPermissions' => $this->buildEntityPermissions('realisationUaProjet'),
            'reponseQcms' => $this->reponseQcmService->allForSelect(),
            'realisationUaPrototypePermissions' => $this->buildEntityPermissions('realisationUaPrototype'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->realisationMicroCompetenceService->getRelationsSummary($item);
    }
}
