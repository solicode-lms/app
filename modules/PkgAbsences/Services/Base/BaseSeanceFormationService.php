<?php
// Gapp v3



namespace Modules\PkgAbsences\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Services\SeancePlanningService;

/**
 * Service de base généré par Gapp pour l'entité SeanceFormation.
 *
 * @gapp-version V3
 */
class BaseSeanceFormationService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour SeanceFormation.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'seance_planning_id',
        'date_seance',
        'remarque',
        'est_cloturee',
        'forcer_confirmation_apprenant',
        'est_creee_automatiquement',
    ];

    protected array $index_with_relations = ['seancePlanning'];
    protected array $booleanFields = ['est_cloturee', 'forcer_confirmation_apprenant', 'est_creee_automatiquement'];
    protected array $dateTimeFields = ['date_seance'];
    protected array $manyToOneMeta = ['seancePlanning' => 'id'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'seance_planning_id',
    ];

    protected array $inlineFieldTypes = [
        'seance_planning_id' => 'select',
    ];

    /**
     * Constructeur de BaseSeanceFormationService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new SeanceFormation());
        $this->title = __('PkgAbsences::seanceFormation.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $seancePlanningService = new SeancePlanningService();
        $seancePlanningIds = $this->getAvailableFilterValues('seance_planning_id');
        $seancePlannings = $seancePlanningService->getByIds($seancePlanningIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgAbsences::seancePlanning.plural'),
            'seance_planning_id',
            SeancePlanning::class,
            'id',
            $seancePlannings
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(SeanceFormation $seanceFormation, int $limit = 10): array
    {
        $presencesCount = $seanceFormation->presences()->toBase()->count();
        $presencesPreview = $seanceFormation->presences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'seance_formation_id', 'apprenant_id', 'confirme_apprenant_at', 'est_present', 'remarque'])
            ->map(static fn ($presence) => [
                'id' => $presence->id,
                'reference' => $presence->reference,
                'remarque' => $presence->remarque,
                'est_present' => (bool) $presence->est_present,
                'confirme_apprenant_at' => $presence->confirme_apprenant_at
                    ? Carbon::parse($presence->confirme_apprenant_at)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'presences_count' => $presencesCount,
            'presences_preview' => $presencesPreview,
        ];
    }
}
