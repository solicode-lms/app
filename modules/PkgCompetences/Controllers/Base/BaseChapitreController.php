<?php
// Gapp v3



namespace Modules\PkgCompetences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCompetences\App\Exports\ChapitreExport;
use Modules\PkgCompetences\App\Imports\ChapitreImport;
use Modules\PkgCompetences\App\Requests\ChapitreRequest;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgFormation\Services\FormateurService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Chapitre.
 *
 * @gapp-version V3
 */
class BaseChapitreController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'chapitre';
    protected string $viewPrefix = 'PkgCompetences::chapitre';
    protected string $routePrefix = 'chapitres';
    protected string $bulkIdsKey = 'chapitre_ids';
    protected string $formRequestClass = ChapitreRequest::class;
    protected string $singularTranslationKey = 'PkgCompetences::chapitre.singular';
    protected string $pluralTranslationKey = 'PkgCompetences::chapitre.plural';

    protected array $filterableFields = ['UniteApprentissage.Micro_competence_id', 'isOfficiel', 'formateur_id', 'unite_apprentissage_id'];
    protected array $nullableFields = ['code', 'lien', 'description', 'etape'];
    protected array $booleanFields = ['isOfficiel', 'is_imitation_ua'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'code' => '',
        'nom' => '',
        'unite_apprentissage_id' => '',
        'duree_en_heure' => '',
        'isOfficiel' => false,
        'lien' => '',
        'description' => '',
        'etape' => '',
        'type_chapitre' => '',
        'is_imitation_ua' => false,
    ];

    protected ?string $exportClass = ChapitreExport::class;
    protected ?string $importClass = ChapitreImport::class;

    protected ChapitreService $chapitreService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected FormateurService $formateurService;

    /**
     * Initialise les services nécessaires à l'entité Chapitre et à ses sélecteurs relationnels.
     */
    public function __construct(
        ChapitreService $chapitreService,
        UniteApprentissageService $uniteApprentissageService,
        FormateurService $formateurService
    ) {
        parent::__construct();
        $this->service = $chapitreService;
        $this->chapitreService = $chapitreService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->formateurService = $formateurService;
    }

    /**
     * Crée un(e) chapitre validé(e) par `ChapitreRequest` via `CrudController::handleStore()`.
     */
    public function store(ChapitreRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) chapitre validé(e) par `ChapitreRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ChapitreRequest $request, string $id)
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
            'uniteApprentissages' => $this->uniteApprentissageService->all(),
            'formateurs' => $this->formateurService->all(),
        ];
    }
}
