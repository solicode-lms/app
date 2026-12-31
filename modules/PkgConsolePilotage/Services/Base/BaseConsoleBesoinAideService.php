<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\Services\Base;

use Modules\Core\Services\StatBase3Service;

/**
 * Service de base généré par Gapp pour l'entité ConsoleBesoinAide.
 *
 * @gapp-version V3
 */
class BaseConsoleBesoinAideService extends StatBase3Service
{
    protected string $statProviderKey = 'stats.blocage.ouverts';
    public string $modelName = 'consoleBesoinAide';
    public ?string $moduleName = 'PkgConsolePilotage';
    protected array $statFields = ['apprenant_nom', 'tache_titre', 'source', 'etat_code', 'priority_score'];

    /**
     * Colonnes recherchables et éditables par défaut pour ConsoleBesoinAide.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'apprenant_nom',
        'tache_titre',
        'source',
        'etat_code',
        'priority_score',
    ];

    protected string $labelAttribute = 'apprenant_nom';

    protected array $inlineEditableFields = [
        'apprenant_nom',
        'tache_titre',
        'source',
        'etat_code',
    ];

    protected array $inlineFieldTypes = [
        'apprenant_nom' => 'string',
        'tache_titre' => 'string',
        'source' => 'string',
        'etat_code' => 'string',
    ];

    /**
     * Constructeur de BaseConsoleBesoinAideService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgConsolePilotage::consoleBesoinAide.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgConsolePilotage::consoleBesoinAide.source')),
            'field' => 'source',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgConsolePilotage::consoleBesoinAide.etat_code')),
            'field' => 'etat_code',
            'type' => 'String',
            'options' => [],
        ];
    }
}
