<?php
// Gapp v3



namespace Modules\PkgAbsences\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Services\EmploiTempService;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;

/**
 * Service de base généré par Gapp pour l'entité SeancePlanning.
 *
 * @gapp-version V3
 */
class BaseSeancePlanningService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour SeancePlanning.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'emploi_temps_id',
        'groupe_id',
        'jour_semaine',
        'code_seance',
        'est_confirmee',
        'remarque',
    ];

    protected array $index_with_relations = ['emploiTemps', 'groupe'];
    protected array $booleanFields = ['jour_semaine', 'est_confirmee'];
    protected array $manyToOneMeta = ['emploiTemps' => 'titre', 'groupe' => 'code'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'emploi_temps_id',
        'groupe_id',
    ];

    protected array $inlineFieldTypes = [
        'emploi_temps_id' => 'select',
        'groupe_id' => 'select',
    ];

    /**
     * Constructeur de BaseSeancePlanningService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new SeancePlanning());
        $this->title = __('PkgAbsences::seancePlanning.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $emploiTempService = new EmploiTempService();
        $emploiTempIds = $this->getAvailableFilterValues('emploi_temps_id');
        $emploiTemps = $emploiTempService->getByIds($emploiTempIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgAbsences::emploiTemp.plural'),
            'emploi_temps_id',
            EmploiTemp::class,
            'titre',
            $emploiTemps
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
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(SeancePlanning $seancePlanning, int $limit = 10): array
    {
        $seanceFormationsCount = $seancePlanning->seanceFormations()->toBase()->count();
        $seanceFormationsPreview = $seancePlanning->seanceFormations()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'seance_planning_id', 'date_seance', 'remarque', 'est_cloturee', 'forcer_confirmation_apprenant', 'est_creee_automatiquement'])
            ->map(static fn ($seanceFormation) => [
                'id' => $seanceFormation->id,
                'reference' => $seanceFormation->reference,
                'remarque' => $seanceFormation->remarque,
                'est_cloturee' => (bool) $seanceFormation->est_cloturee,
                'forcer_confirmation_apprenant' => (bool) $seanceFormation->forcer_confirmation_apprenant,
                'est_creee_automatiquement' => (bool) $seanceFormation->est_creee_automatiquement,
                'date_seance' => $seanceFormation->date_seance
                    ? Carbon::parse($seanceFormation->date_seance)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'seanceFormations_count' => $seanceFormationsCount,
            'seanceFormations_preview' => $seanceFormationsPreview,
        ];
    }
}
