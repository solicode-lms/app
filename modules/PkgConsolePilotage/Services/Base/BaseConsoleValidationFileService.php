<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\Services\Base;

use Modules\Core\Services\StatBase3Service;

/**
 * Service de base généré par Gapp pour l'entité ConsoleValidationFile.
 *
 * @gapp-version V3
 */
class BaseConsoleValidationFileService extends StatBase3Service
{
    protected string $statProviderKey = 'stats.validation.file';
    public string $modelName = 'consoleValidationFile';
    public ?string $moduleName = 'PkgConsolePilotage';
    protected array $statFields = ['apprenant_nom', 'tache_titre', 'priorite', 'pairs_eligibles_count', 'is_over_48h', 'priority_score'];

    /**
     * Colonnes recherchables et éditables par défaut pour ConsoleValidationFile.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'apprenant_nom',
        'tache_titre',
        'priorite',
        'pairs_eligibles_count',
        'is_over_48h',
        'priority_score',
    ];

    protected array $booleanFields = ['is_over_48h'];
    protected string $labelAttribute = 'apprenant_nom';

    protected array $inlineEditableFields = [
        'apprenant_nom',
        'tache_titre',
        'priorite',
        'pairs_eligibles_count',
        'is_over_48h',
    ];

    protected array $inlineFieldTypes = [
        'apprenant_nom' => 'string',
        'tache_titre' => 'string',
        'priorite' => 'number',
        'pairs_eligibles_count' => 'number',
        'is_over_48h' => 'boolean',
    ];

    /**
     * Constructeur de BaseConsoleValidationFileService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgConsolePilotage::consoleValidationFile.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgConsolePilotage::consoleValidationFile.priorite')),
            'field' => 'priorite',
            'type' => 'Integer',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgConsolePilotage::consoleValidationFile.is_over_48h')),
            'field' => 'is_over_48h',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];
    }
}
