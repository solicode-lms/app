<?php
// Gapp v3



namespace Modules\PkgWidgets\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgWidgets\Models\SnapshotIndicateurRecherche;

/**
 * Service de base généré par Gapp pour l'entité SnapshotIndicateurRecherche.
 *
 * @gapp-version V3
 */
class BaseSnapshotIndicateurRechercheService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour SnapshotIndicateurRecherche.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'code_indicateur',
        'widget_reference',
        'periode_label',
        'date_capture',
        'valeur_calculee',
        'donnees_detail_json',
        'taille_echantillon',
        'regle_appliquee',
        'etat_donnee',
        'annee_formation_id',
        'filiere_id',
        'groupe_id',
        'projet_id',
    ];

    protected array $index_with_relations = ['anneeFormation', 'filiere', 'groupe', 'projet'];
    protected array $dateTimeFields = ['date_capture'];
    protected array $manyToOneMeta = ['anneeFormation' => 'titre', 'filiere' => 'code', 'groupe' => 'code', 'projet' => 'titre'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'annee_formation_id',
        'filiere_id',
        'groupe_id',
        'projet_id',
    ];

    protected array $inlineFieldTypes = [
        'annee_formation_id' => 'select',
        'filiere_id' => 'select',
        'groupe_id' => 'select',
        'projet_id' => 'select',
    ];

    /**
     * Constructeur de BaseSnapshotIndicateurRechercheService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new SnapshotIndicateurRecherche());
        $this->title = __('PkgWidgets::snapshotIndicateurRecherche.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $anneeFormationService = new AnneeFormationService();
        $anneeFormationIds = $this->getAvailableFilterValues('annee_formation_id');
        $anneeFormations = $anneeFormationService->getByIds($anneeFormationIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::anneeFormation.plural'),
            'annee_formation_id',
            AnneeFormation::class,
            'titre',
            $anneeFormations
        );

        $filiereService = new FiliereService();
        $filiereIds = $this->getAvailableFilterValues('filiere_id');
        $filieres = $filiereService->getByIds($filiereIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::filiere.plural'),
            'filiere_id',
            Filiere::class,
            'code',
            $filieres
        );

        $groupeService = new GroupeService();
        $groupeIds = $this->getAvailableFilterValues('groupe_id');
        $groupes = $groupeService->getByIds($groupeIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprenants::groupe.plural'),
            'groupe_id',
            Groupe::class,
            'code',
            $groupes
        );

        $projetService = new ProjetService();
        $projetIds = $this->getAvailableFilterValues('projet_id');
        $projets = $projetService->getByIds($projetIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCreationProjet::projet.plural'),
            'projet_id',
            Projet::class,
            'titre',
            $projets
        );
    }
}
