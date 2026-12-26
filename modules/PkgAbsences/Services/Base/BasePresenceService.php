<?php
// Gapp v3



namespace Modules\PkgAbsences\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Services\ApprenantService;

/**
 * Service de base généré par Gapp pour l'entité Presence.
 *
 * @gapp-version V3
 */
class BasePresenceService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Presence.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'seance_formation_id',
        'apprenant_id',
        'confirme_apprenant_at',
        'est_present',
        'remarque',
    ];

    protected array $index_with_relations = ['seanceFormation', 'apprenant'];
    protected array $booleanFields = ['est_present'];
    protected array $dateTimeFields = ['confirme_apprenant_at'];
    protected array $manyToOneMeta = ['seanceFormation' => 'id', 'apprenant' => 'nom'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'seance_formation_id',
        'apprenant_id',
    ];

    protected array $inlineFieldTypes = [
        'seance_formation_id' => 'select',
        'apprenant_id' => 'select',
    ];

    /**
     * Constructeur de BasePresenceService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Presence());
        $this->title = __('PkgAbsences::presence.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        if (!$this->shouldScopeByOwnership()) {
            $seanceFormationService = new SeanceFormationService();
            $seanceFormationIds = $this->getAvailableFilterValues('seance_formation_id');
            $seanceFormations = $seanceFormationService->getByIds($seanceFormationIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgAbsences::seanceFormation.plural'),
                'seance_formation_id',
                SeanceFormation::class,
                'id',
                $seanceFormations
            );
        }

        if (!$this->shouldScopeByOwnership()) {
            $apprenantService = new ApprenantService();
            $apprenantIds = $this->getAvailableFilterValues('apprenant_id');
            $apprenants = $apprenantService->getByIds($apprenantIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgApprenants::apprenant.plural'),
                'apprenant_id',
                Apprenant::class,
                'nom',
                $apprenants
            );
        }
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Presence $presence, int $limit = 10): array
    {
        $presenceTacheAbsencesCount = $presence->presenceTacheAbsences()->toBase()->count();
        $presenceTacheAbsencesPreview = $presence->presenceTacheAbsences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'presence_id', 'realisation_tache_id', 'ancien_etat_realisation_tache_id'])
            ->map(static fn ($presenceTacheAbsence) => [
                'id' => $presenceTacheAbsence->id,
                'reference' => $presenceTacheAbsence->reference,
            ])
            ->values()
            ->all();

        return [
            'presenceTacheAbsences_count' => $presenceTacheAbsencesCount,
            'presenceTacheAbsences_preview' => $presenceTacheAbsencesPreview,
        ];
    }
}
