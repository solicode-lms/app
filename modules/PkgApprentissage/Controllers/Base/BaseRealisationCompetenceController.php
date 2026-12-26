<?php
// Gapp v3



namespace Modules\PkgApprentissage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprentissage\App\Exports\RealisationCompetenceExport;
use Modules\PkgApprentissage\App\Imports\RealisationCompetenceImport;
use Modules\PkgApprentissage\App\Requests\RealisationCompetenceRequest;
use Modules\PkgApprentissage\Models\EtatRealisationCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationUa;
use Modules\PkgApprentissage\Services\EtatRealisationCompetenceService;
use Modules\PkgApprentissage\Services\RealisationCompetenceService;
use Modules\PkgApprentissage\Services\RealisationModuleService;
use Modules\PkgCompetences\Services\CompetenceService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgCompetences\Services\UniteApprentissageService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationCompetence.
 *
 * @gapp-version V3
 */
class BaseRealisationCompetenceController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'realisationCompetence';
    protected string $viewPrefix = 'PkgApprentissage::realisationCompetence';
    protected string $routePrefix = 'realisationCompetences';
    protected string $bulkIdsKey = 'realisationCompetence_ids';
    protected string $formRequestClass = RealisationCompetenceRequest::class;
    protected string $singularTranslationKey = 'PkgApprentissage::realisationCompetence.singular';
    protected string $pluralTranslationKey = 'PkgApprentissage::realisationCompetence.plural';

    protected array $filterableFields = ['competence_id', 'realisation_module_id', 'apprenant_id', 'etat_realisation_competence_id'];
    protected array $nullableFields = ['note_cache', 'etat_realisation_competence_id', 'bareme_cache', 'dernier_update', 'commentaire_formateur', 'date_debut', 'date_fin', 'taux_rythme_cache'];
    protected array $defaultFormValues = [
        'competence_id' => '',
        'realisation_module_id' => '',
        'apprenant_id' => '',
        'progression_cache' => '',
        'note_cache' => '',
        'etat_realisation_competence_id' => '',
        'bareme_cache' => '',
        'bareme_non_evalue_cache' => '',
        'dernier_update' => '',
        'commentaire_formateur' => '',
        'date_debut' => '',
        'date_fin' => '',
        'progression_ideal_cache' => '',
        'taux_rythme_cache' => '',
        'pourcentage_non_valide_cache' => '',
    ];

    protected ?string $exportClass = RealisationCompetenceExport::class;
    protected ?string $importClass = RealisationCompetenceImport::class;

    protected RealisationCompetenceService $realisationCompetenceService;
    protected CompetenceService $competenceService;
    protected RealisationModuleService $realisationModuleService;
    protected ApprenantService $apprenantService;
    protected EtatRealisationCompetenceService $etatRealisationCompetenceService;
    protected MicroCompetenceService $microCompetenceService;
    protected UniteApprentissageService $uniteApprentissageService;

    /**
     * Initialise les services nécessaires à l'entité RealisationCompetence et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationCompetenceService $realisationCompetenceService,
        CompetenceService $competenceService,
        RealisationModuleService $realisationModuleService,
        ApprenantService $apprenantService,
        EtatRealisationCompetenceService $etatRealisationCompetenceService,
        MicroCompetenceService $microCompetenceService,
        UniteApprentissageService $uniteApprentissageService
    ) {
        parent::__construct();
        $this->service = $realisationCompetenceService;
        $this->realisationCompetenceService = $realisationCompetenceService;
        $this->competenceService = $competenceService;
        $this->realisationModuleService = $realisationModuleService;
        $this->apprenantService = $apprenantService;
        $this->etatRealisationCompetenceService = $etatRealisationCompetenceService;
        $this->microCompetenceService = $microCompetenceService;
        $this->uniteApprentissageService = $uniteApprentissageService;
    }

    /**
     * Crée un(e) realisationCompetence validé(e) par `RealisationCompetenceRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationCompetenceRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationCompetence validé(e) par `RealisationCompetenceRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationCompetenceRequest $request, string $id)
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
            'competences' => $this->competenceService->allForSelect(),
            'realisationModules' => $this->realisationModuleService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatRealisationCompetences' => EtatRealisationCompetence::with('sysColor')->orderBy('ordre')->get(),
            'microCompetences' => $this->microCompetenceService->allForSelect(),
            'etatRealisationMicroCompetences' => EtatRealisationMicroCompetence::with('sysColor')->orderBy('ordre')->get(),
            'realisationMicroCompetencePermissions' => $this->buildEntityPermissions('realisationMicroCompetence'),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'etatRealisationUas' => EtatRealisationUa::with('sysColor')->orderBy('ordre')->get(),
            'realisationUaPermissions' => $this->buildEntityPermissions('realisationUa'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->realisationCompetenceService->getRelationsSummary($item);
    }
}
