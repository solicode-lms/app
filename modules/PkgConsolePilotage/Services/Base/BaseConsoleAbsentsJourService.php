<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\Services\Base;

use Modules\Core\Services\StatBase3Service;

/**
 * Service de base généré par Gapp pour l'entité ConsoleAbsentsJour.
 *
 * @gapp-version V3
 */
class BaseConsoleAbsentsJourService extends StatBase3Service
{
    protected string $statProviderKey = 'stats.assiduite.jour';
    public string $modelName = 'consoleAbsentsJour';
    public ?string $moduleName = 'PkgConsolePilotage';
    protected array $statFields = ['code_seance', 'groupe_nom', 'est_cloturee', 'absents_count', 'non_valides_count', 'priority_score'];

    /**
     * Colonnes recherchables et éditables par défaut pour ConsoleAbsentsJour.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'code_seance',
        'groupe_nom',
        'est_cloturee',
        'absents_count',
        'non_valides_count',
        'priority_score',
    ];

    protected array $booleanFields = ['est_cloturee'];
    protected string $labelAttribute = 'code_seance';

    protected array $inlineEditableFields = [
        'code_seance',
        'groupe_nom',
        'est_cloturee',
        'absents_count',
        'non_valides_count',
    ];

    protected array $inlineFieldTypes = [
        'code_seance' => 'string',
        'groupe_nom' => 'string',
        'est_cloturee' => 'boolean',
        'absents_count' => 'number',
        'non_valides_count' => 'number',
    ];

    /**
     * Constructeur de BaseConsoleAbsentsJourService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgConsolePilotage::consoleAbsentsJour.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.est_cloturee')),
            'field' => 'est_cloturee',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];
    }
}
