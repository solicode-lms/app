<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\Services\Base;

use Modules\Core\Services\StatBase3Service;

/**
 * Service de base généré par Gapp pour l'entité ConsoleActiviteSeance.
 *
 * @gapp-version V3
 */
class BaseConsoleActiviteSeanceService extends StatBase3Service
{
    protected string $statProviderKey = 'stats.engagement.seance';
    public string $modelName = 'consoleActiviteSeance';
    public ?string $moduleName = 'PkgConsolePilotage';
    protected array $statFields = ['apprenant_nom', 'parcours_code', 'tache_titre', 'statut_code', 'priority_score', 'is_urgent'];

    /**
     * Colonnes recherchables et éditables par défaut pour ConsoleActiviteSeance.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'apprenant_nom',
        'parcours_code',
        'tache_titre',
        'statut_code',
        'priority_score',
        'is_urgent',
    ];

    protected array $booleanFields = ['is_urgent'];
    protected string $labelAttribute = 'apprenant_nom';

    protected array $inlineEditableFields = [
        'apprenant_nom',
        'parcours_code',
        'tache_titre',
        'statut_code',
    ];

    protected array $inlineFieldTypes = [
        'apprenant_nom' => 'string',
        'parcours_code' => 'string',
        'tache_titre' => 'string',
        'statut_code' => 'string',
    ];

    /**
     * Constructeur de BaseConsoleActiviteSeanceService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgConsolePilotage::consoleActiviteSeance.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgConsolePilotage::consoleActiviteSeance.parcours_code')),
            'field' => 'parcours_code',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgConsolePilotage::consoleActiviteSeance.statut_code')),
            'field' => 'statut_code',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgConsolePilotage::consoleActiviteSeance.is_urgent')),
            'field' => 'is_urgent',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];
    }
}
