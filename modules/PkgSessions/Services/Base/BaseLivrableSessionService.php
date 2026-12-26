<?php
// Gapp v3



namespace Modules\PkgSessions\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationProjet\Services\NatureLivrableService;
use Modules\PkgSessions\Models\LivrableSession;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Service de base généré par Gapp pour l'entité LivrableSession.
 *
 * @gapp-version V3
 */
class BaseLivrableSessionService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour LivrableSession.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'reference',
        'titre',
        'description',
        'session_formation_id',
        'nature_livrable_id',
    ];

    protected array $index_with_relations = ['sessionFormation', 'natureLivrable'];
    protected array $manyToOneMeta = ['sessionFormation' => 'code', 'natureLivrable' => 'nom'];
    protected string $labelAttribute = 'titre';

    protected array $inlineEditableFields = [
        'ordre',
        'titre',
        'session_formation_id',
        'nature_livrable_id',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'titre' => 'string',
        'session_formation_id' => 'select',
        'nature_livrable_id' => 'select',
    ];

    /**
     * Constructeur de BaseLivrableSessionService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new LivrableSession());
        $this->title = __('PkgSessions::livrableSession.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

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

        $natureLivrableService = new NatureLivrableService();
        $natureLivrableIds = $this->getAvailableFilterValues('nature_livrable_id');
        $natureLivrables = $natureLivrableService->getByIds($natureLivrableIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCreationProjet::natureLivrable.plural'),
            'nature_livrable_id',
            NatureLivrable::class,
            'nom',
            $natureLivrables
        );
    }
}
