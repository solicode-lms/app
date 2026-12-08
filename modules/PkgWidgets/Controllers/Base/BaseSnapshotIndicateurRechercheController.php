<?php
// Gapp v3



namespace Modules\PkgWidgets\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgWidgets\App\Exports\SnapshotIndicateurRechercheExport;
use Modules\PkgWidgets\App\Imports\SnapshotIndicateurRechercheImport;
use Modules\PkgWidgets\App\Requests\SnapshotIndicateurRechercheRequest;
use Modules\PkgWidgets\Services\SnapshotIndicateurRechercheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité SnapshotIndicateurRecherche.
 *
 * @gapp-version V3
 */
class BaseSnapshotIndicateurRechercheController extends CrudController
{
    protected string $entitySlug = 'snapshotIndicateurRecherche';
    protected string $viewPrefix = 'PkgWidgets::snapshotIndicateurRecherche';
    protected string $routePrefix = 'snapshotIndicateurRecherches';
    protected string $bulkIdsKey = 'snapshotIndicateurRecherche_ids';
    protected string $formRequestClass = SnapshotIndicateurRechercheRequest::class;
    protected string $singularTranslationKey = 'PkgWidgets::snapshotIndicateurRecherche.singular';
    protected string $pluralTranslationKey = 'PkgWidgets::snapshotIndicateurRecherche.plural';

    protected array $filterableFields = ['annee_formation_id', 'filiere_id', 'groupe_id', 'projet_id'];
    protected array $nullableFields = ['valeur_calculee', 'donnees_detail_json', 'taille_echantillon', 'annee_formation_id', 'filiere_id', 'groupe_id', 'projet_id'];
    protected array $defaultFormValues = [
        'code_indicateur' => '',
        'widget_reference' => '',
        'periode_label' => '',
        'date_capture' => '',
        'valeur_calculee' => '',
        'donnees_detail_json' => '',
        'taille_echantillon' => '',
        'regle_appliquee' => '',
        'etat_donnee' => '',
        'annee_formation_id' => '',
        'filiere_id' => '',
        'groupe_id' => '',
        'projet_id' => '',
    ];

    protected ?string $exportClass = SnapshotIndicateurRechercheExport::class;
    protected ?string $importClass = SnapshotIndicateurRechercheImport::class;

    protected SnapshotIndicateurRechercheService $snapshotIndicateurRechercheService;
    protected AnneeFormationService $anneeFormationService;
    protected FiliereService $filiereService;
    protected GroupeService $groupeService;
    protected ProjetService $projetService;

    /**
     * Initialise les services nécessaires à l'entité SnapshotIndicateurRecherche et à ses sélecteurs relationnels.
     */
    public function __construct(
        SnapshotIndicateurRechercheService $snapshotIndicateurRechercheService,
        AnneeFormationService $anneeFormationService,
        FiliereService $filiereService,
        GroupeService $groupeService,
        ProjetService $projetService
    ) {
        parent::__construct();
        $this->service = $snapshotIndicateurRechercheService;
        $this->snapshotIndicateurRechercheService = $snapshotIndicateurRechercheService;
        $this->anneeFormationService = $anneeFormationService;
        $this->filiereService = $filiereService;
        $this->groupeService = $groupeService;
        $this->projetService = $projetService;
    }

    /**
     * Crée un(e) snapshotIndicateurRecherche validé(e) par `SnapshotIndicateurRechercheRequest` via `CrudController::handleStore()`.
     */
    public function store(SnapshotIndicateurRechercheRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) snapshotIndicateurRecherche validé(e) par `SnapshotIndicateurRechercheRequest` via `CrudController::handleUpdate()`.
     */
    public function update(SnapshotIndicateurRechercheRequest $request, string $id)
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
            'anneeFormations' => $this->anneeFormationService->all(),
            'filieres' => $this->filiereService->all(),
            'groupes' => $this->groupeService->all(),
            'projets' => $this->projetService->all(),
        ];
    }
}
