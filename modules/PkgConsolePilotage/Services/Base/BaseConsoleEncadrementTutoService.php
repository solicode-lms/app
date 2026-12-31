<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\Services\Base;

use Modules\Core\Services\StatBase3Service;

/**
 * Service de base généré par Gapp pour l'entité ConsoleEncadrementTuto.
 *
 * @gapp-version V3
 */
class BaseConsoleEncadrementTutoService extends StatBase3Service
{
    protected string $statProviderKey = 'stats.encadrement.tuto';
    public string $modelName = 'consoleEncadrementTuto';
    public ?string $moduleName = 'PkgConsolePilotage';
    protected array $statFields = ['apprenant_nom', 'etat_code', 'tache_titre', 'date_debut_label', 'priority_score'];

    /**
     * Colonnes recherchables et éditables par défaut pour ConsoleEncadrementTuto.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'apprenant_nom',
        'etat_code',
        'tache_titre',
        'date_debut_label',
        'priority_score',
    ];

    protected string $labelAttribute = 'apprenant_nom';

    protected array $inlineEditableFields = [
        'apprenant_nom',
        'etat_code',
        'tache_titre',
        'date_debut_label',
    ];

    protected array $inlineFieldTypes = [
        'apprenant_nom' => 'string',
        'etat_code' => 'string',
        'tache_titre' => 'string',
        'date_debut_label' => 'string',
    ];

    /**
     * Constructeur de BaseConsoleEncadrementTutoService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgConsolePilotage::consoleEncadrementTuto.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgConsolePilotage::consoleEncadrementTuto.etat_code')),
            'field' => 'etat_code',
            'type' => 'String',
            'options' => [],
        ];
    }
}
