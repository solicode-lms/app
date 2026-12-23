<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgRealisationProjets\App\Exports\RealisationProjetExport;
use Modules\PkgRealisationProjets\App\Imports\RealisationProjetImport;
use Modules\PkgRealisationProjets\App\Requests\RealisationProjetRequest;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\EtatsRealisationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationProjet.
 *
 * @gapp-version V3
 */
class BaseRealisationProjetController extends CrudController
{
    protected string $entitySlug = 'realisationProjet';
    protected string $viewPrefix = 'PkgRealisationProjets::realisationProjet';
    protected string $routePrefix = 'realisationProjets';
    protected string $bulkIdsKey = 'realisationProjet_ids';
    protected string $formRequestClass = RealisationProjetRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationProjets::realisationProjet.singular';
    protected string $pluralTranslationKey = 'PkgRealisationProjets::realisationProjet.plural';

    protected array $filterableFields = ['affectation_projet_id', 'apprenant_id', 'etats_realisation_projet_id'];
    protected array $nullableFields = ['etats_realisation_projet_id', 'note_cache', 'date_fin', 'bareme_cache', 'progression_execution_cache'];
    protected array $booleanFields = ['cache_est_valide_prototype_premier_essai'];
    protected array $defaultFormValues = [
        'affectation_projet_id' => '',
        'apprenant_id' => '',
        'etats_realisation_projet_id' => '',
        'note_cache' => '',
        'date_debut' => '',
        'date_fin' => '',
        'bareme_cache' => '',
        'progression_execution_cache' => '',
    ];

    protected ?string $exportClass = RealisationProjetExport::class;
    protected ?string $importClass = RealisationProjetImport::class;

    protected RealisationProjetService $realisationProjetService;
    protected AffectationProjetService $affectationProjetService;
    protected ApprenantService $apprenantService;
    protected EtatsRealisationProjetService $etatsRealisationProjetService;
    protected LivrableService $livrableService;

    /**
     * Initialise les services nécessaires à l'entité RealisationProjet et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationProjetService $realisationProjetService,
        AffectationProjetService $affectationProjetService,
        ApprenantService $apprenantService,
        EtatsRealisationProjetService $etatsRealisationProjetService,
        LivrableService $livrableService
    ) {
        parent::__construct();
        $this->service = $realisationProjetService;
        $this->realisationProjetService = $realisationProjetService;
        $this->affectationProjetService = $affectationProjetService;
        $this->apprenantService = $apprenantService;
        $this->etatsRealisationProjetService = $etatsRealisationProjetService;
        $this->livrableService = $livrableService;
    }

    /**
     * Crée un(e) realisationProjet validé(e) par `RealisationProjetRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationProjetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationProjet validé(e) par `RealisationProjetRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationProjetRequest $request, string $id)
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
            'affectationProjets' => $this->affectationProjetService->all(),
            'apprenants' => $this->apprenantService->all(),
            'etatsRealisationProjets' => EtatsRealisationProjet::with('sysColor')->orderBy('ordre')->get(),
            'livrables' => $this->livrableService->all(),
            'realisationProjets' => $this->realisationProjetService->all(),
            'livrablesRealisationPermissions' => $this->buildEntityPermissions('livrablesRealisation'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->realisationProjetService->getRelationsSummary($item);
    }
}
