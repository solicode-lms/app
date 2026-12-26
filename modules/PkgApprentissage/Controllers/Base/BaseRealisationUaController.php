<?php
// Gapp v3



namespace Modules\PkgApprentissage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprentissage\App\Exports\RealisationUaExport;
use Modules\PkgApprentissage\App\Imports\RealisationUaImport;
use Modules\PkgApprentissage\App\Requests\RealisationUaRequest;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;
use Modules\PkgApprentissage\Models\EtatRealisationUa;
use Modules\PkgApprentissage\Services\EtatRealisationUaService;
use Modules\PkgApprentissage\Services\RealisationMicroCompetenceService;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgQcm\Services\ReponseQcmService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationUa.
 *
 * @gapp-version V3
 */
class BaseRealisationUaController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'realisationUa';
    protected string $viewPrefix = 'PkgApprentissage::realisationUa';
    protected string $routePrefix = 'realisationUas';
    protected string $bulkIdsKey = 'realisationUa_ids';
    protected string $formRequestClass = RealisationUaRequest::class;
    protected string $singularTranslationKey = 'PkgApprentissage::realisationUa.singular';
    protected string $pluralTranslationKey = 'PkgApprentissage::realisationUa.plural';

    protected array $filterableFields = ['unite_apprentissage_id', 'realisation_micro_competence_id', 'etat_realisation_ua_id'];
    protected array $nullableFields = ['etat_realisation_ua_id', 'note_cache', 'bareme_cache', 'note_cc_cache', 'date_debut', 'bareme_cc_cache', 'date_fin', 'dernier_update', 'commentaire_formateur', 'taux_rythme_cache'];
    protected array $defaultFormValues = [
        'unite_apprentissage_id' => '',
        'realisation_micro_competence_id' => '',
        'etat_realisation_ua_id' => '',
        'progression_cache' => '',
        'note_cache' => '',
        'bareme_cache' => '',
        'bareme_non_evalue_cache' => '',
        'note_cc_cache' => '',
        'date_debut' => '',
        'bareme_cc_cache' => '',
        'date_fin' => '',
        'dernier_update' => '',
        'commentaire_formateur' => '',
        'progression_ideal_cache' => '',
        'pourcentage_non_valide_cache' => '',
        'taux_rythme_cache' => '',
    ];

    protected ?string $exportClass = RealisationUaExport::class;
    protected ?string $importClass = RealisationUaImport::class;

    protected RealisationUaService $realisationUaService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected RealisationMicroCompetenceService $realisationMicroCompetenceService;
    protected EtatRealisationUaService $etatRealisationUaService;
    protected ChapitreService $chapitreService;
    protected RealisationTacheService $realisationTacheService;
    protected ReponseQcmService $reponseQcmService;

    /**
     * Initialise les services nécessaires à l'entité RealisationUa et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationUaService $realisationUaService,
        UniteApprentissageService $uniteApprentissageService,
        RealisationMicroCompetenceService $realisationMicroCompetenceService,
        EtatRealisationUaService $etatRealisationUaService,
        ChapitreService $chapitreService,
        RealisationTacheService $realisationTacheService,
        ReponseQcmService $reponseQcmService
    ) {
        parent::__construct();
        $this->service = $realisationUaService;
        $this->realisationUaService = $realisationUaService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->realisationMicroCompetenceService = $realisationMicroCompetenceService;
        $this->etatRealisationUaService = $etatRealisationUaService;
        $this->chapitreService = $chapitreService;
        $this->realisationTacheService = $realisationTacheService;
        $this->reponseQcmService = $reponseQcmService;
    }

    /**
     * Crée un(e) realisationUa validé(e) par `RealisationUaRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationUaRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationUa validé(e) par `RealisationUaRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationUaRequest $request, string $id)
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
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'realisationMicroCompetences' => $this->realisationMicroCompetenceService->allForSelect(),
            'etatRealisationUas' => EtatRealisationUa::with('sysColor')->orderBy('ordre')->get(),
            'chapitres' => $this->chapitreService->allForSelect(),
            'etatRealisationChapitres' => EtatRealisationChapitre::with('sysColor')->orderBy('ordre')->get(),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'realisationChapitrePermissions' => $this->buildEntityPermissions('realisationChapitre'),
            'reponseQcms' => $this->reponseQcmService->allForSelect(),
            'realisationUaPrototypePermissions' => $this->buildEntityPermissions('realisationUaPrototype'),
            'realisationUaProjetPermissions' => $this->buildEntityPermissions('realisationUaProjet'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->realisationUaService->getRelationsSummary($item);
    }
}
