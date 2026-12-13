<?php
// Gapp v3



namespace Modules\PkgSessions\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgSessions\Models\AlignementUa;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Service de base généré par Gapp pour l'entité AlignementUa.
 *
 * @gapp-version V3
 */
class BaseAlignementUaService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour AlignementUa.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'unite_apprentissage_id',
        'session_formation_id',
        'description',
        'reference',
    ];

    protected array $index_with_relations = ['uniteApprentissage', 'sessionFormation'];
    protected array $manyToOneMeta = ['uniteApprentissage' => 'code', 'sessionFormation' => 'code'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'ordre',
        'unite_apprentissage_id',
        'session_formation_id',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'unite_apprentissage_id' => 'select',
        'session_formation_id' => 'select',
    ];

    /**
     * Constructeur de BaseAlignementUaService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new AlignementUa());
        $this->title = __('PkgSessions::alignementUa.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $uniteApprentissageService = new UniteApprentissageService();
        $uniteApprentissageIds = $this->getAvailableFilterValues('unite_apprentissage_id');
        $uniteApprentissages = $uniteApprentissageService->getByIds($uniteApprentissageIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::uniteApprentissage.plural'),
            'unite_apprentissage_id',
            UniteApprentissage::class,
            'code',
            $uniteApprentissages
        );

        $sessionFormationService = new SessionFormationService();
        $sessionFormationIds = $this->getAvailableFilterValues('session_formation_id');
        $sessionFormations = $sessionFormationService->getByIds($sessionFormationIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgSessions::sessionFormation.plural'),
            'session_formation_id',
            SessionFormation::class,
            'code',
            $sessionFormations
        );
    }
}
