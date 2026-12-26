<?php
// Gapp v3



namespace Modules\PkgApprentissage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprentissage\App\Exports\RealisationChapitreExport;
use Modules\PkgApprentissage\App\Imports\RealisationChapitreImport;
use Modules\PkgApprentissage\App\Requests\RealisationChapitreRequest;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;
use Modules\PkgApprentissage\Services\EtatRealisationChapitreService;
use Modules\PkgApprentissage\Services\RealisationChapitreService;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationChapitre.
 *
 * @gapp-version V3
 */
class BaseRealisationChapitreController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'realisationChapitre';
    protected string $viewPrefix = 'PkgApprentissage::realisationChapitre';
    protected string $routePrefix = 'realisationChapitres';
    protected string $bulkIdsKey = 'realisationChapitre_ids';
    protected string $formRequestClass = RealisationChapitreRequest::class;
    protected string $singularTranslationKey = 'PkgApprentissage::realisationChapitre.singular';
    protected string $pluralTranslationKey = 'PkgApprentissage::realisationChapitre.plural';

    protected array $filterableFields = ['Chapitre.UniteApprentissage.Micro_competence_id', 'chapitre_id', 'etat_realisation_chapitre_id', 'RealisationUa.RealisationMicroCompetence.Apprenant.Groupes.Id', 'RealisationUa.RealisationMicroCompetence.Apprenant_id', 'realisation_tache_id', 'realisation_ua_id'];
    protected array $nullableFields = ['etat_realisation_chapitre_id', 'date_debut', 'date_fin', 'dernier_update', 'realisation_tache_id', 'commentaire_formateur'];
    protected array $defaultFormValues = [
        'chapitre_id' => '',
        'etat_realisation_chapitre_id' => '',
        'date_debut' => '',
        'date_fin' => '',
        'dernier_update' => '',
        'realisation_ua_id' => '',
        'realisation_tache_id' => '',
        'commentaire_formateur' => '',
    ];

    protected ?string $exportClass = RealisationChapitreExport::class;
    protected ?string $importClass = RealisationChapitreImport::class;

    protected RealisationChapitreService $realisationChapitreService;
    protected ChapitreService $chapitreService;
    protected EtatRealisationChapitreService $etatRealisationChapitreService;
    protected RealisationUaService $realisationUaService;
    protected RealisationTacheService $realisationTacheService;

    /**
     * Initialise les services nécessaires à l'entité RealisationChapitre et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationChapitreService $realisationChapitreService,
        ChapitreService $chapitreService,
        EtatRealisationChapitreService $etatRealisationChapitreService,
        RealisationUaService $realisationUaService,
        RealisationTacheService $realisationTacheService
    ) {
        parent::__construct();
        $this->service = $realisationChapitreService;
        $this->realisationChapitreService = $realisationChapitreService;
        $this->chapitreService = $chapitreService;
        $this->etatRealisationChapitreService = $etatRealisationChapitreService;
        $this->realisationUaService = $realisationUaService;
        $this->realisationTacheService = $realisationTacheService;
    }

    /**
     * Crée un(e) realisationChapitre validé(e) par `RealisationChapitreRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationChapitreRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationChapitre validé(e) par `RealisationChapitreRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationChapitreRequest $request, string $id)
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
            'chapitres' => $this->chapitreService->allForSelect(),
            'etatRealisationChapitres' => EtatRealisationChapitre::with('sysColor')->orderBy('ordre')->get(),
            'realisationUas' => $this->realisationUaService->allForSelect(),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
        ];
    }
}
