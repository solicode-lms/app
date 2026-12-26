<?php
// Gapp v3



namespace Modules\PkgAbsences\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FormateurService;

/**
 * Service de base généré par Gapp pour l'entité EmploiTemp.
 *
 * @gapp-version V3
 */
class BaseEmploiTempService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EmploiTemp.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'titre',
        'date_debut',
        'date_fin',
        'formateur_id',
        'annee_formation_id',
        'remarque',
        'est_actif',
        'gestion_automatique_absence',
    ];

    protected array $index_with_relations = ['formateur', 'anneeFormation'];
    protected array $booleanFields = ['est_actif', 'gestion_automatique_absence'];
    protected array $dateTimeFields = ['date_debut', 'date_fin'];
    protected array $manyToOneMeta = ['formateur' => 'nom', 'anneeFormation' => 'titre'];
    protected string $labelAttribute = 'titre';

    protected array $inlineEditableFields = [
        'titre',
        'date_debut',
        'date_fin',
        'formateur_id',
        'annee_formation_id',
        'est_actif',
    ];

    protected array $inlineFieldTypes = [
        'titre' => 'string',
        'date_debut' => 'date',
        'date_fin' => 'date',
        'formateur_id' => 'select',
        'annee_formation_id' => 'select',
        'est_actif' => 'boolean',
    ];

    /**
     * Constructeur de BaseEmploiTempService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EmploiTemp());
        $this->title = __('PkgAbsences::emploiTemp.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        if (!$this->shouldScopeByOwnership()) {
            $formateurService = new FormateurService();
            $formateurIds = $this->getAvailableFilterValues('formateur_id');
            $formateurs = $formateurService->getByIds($formateurIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgFormation::formateur.plural'),
                'formateur_id',
                Formateur::class,
                'nom',
                $formateurs
            );
        }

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
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(EmploiTemp $emploiTemp, int $limit = 10): array
    {
        $emploiTempsIdSeancePlanningsCount = $emploiTemp->emploiTempsIdSeancePlannings()->toBase()->count();
        $emploiTempsIdSeancePlanningsPreview = $emploiTemp->emploiTempsIdSeancePlannings()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'emploi_temps_id', 'groupe_id', 'jour_semaine', 'code_seance', 'est_confirmee', 'remarque'])
            ->map(static fn ($seancePlanning) => [
                'id' => $seancePlanning->id,
                'reference' => $seancePlanning->reference,
                'code_seance' => $seancePlanning->code_seance,
                'remarque' => $seancePlanning->remarque,
                'jour_semaine' => (bool) $seancePlanning->jour_semaine,
                'est_confirmee' => (bool) $seancePlanning->est_confirmee,
            ])
            ->values()
            ->all();

        return [
            'emploiTempsIdSeancePlannings_count' => $emploiTempsIdSeancePlanningsCount,
            'emploiTempsIdSeancePlannings_preview' => $emploiTempsIdSeancePlanningsPreview,
        ];
    }
}
