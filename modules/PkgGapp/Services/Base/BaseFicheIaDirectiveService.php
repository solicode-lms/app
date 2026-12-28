<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\YamlBase3Service;
use Modules\PkgGapp\Services\GappEntityService;

/**
 * Service de base généré par Gapp pour l'entité FicheIaDirective.
 *
 * @gapp-version V3
 */
class BaseFicheIaDirectiveService extends YamlBase3Service
{
    protected string $storageFile = 'gapp/fiches-ia';
    public string $modelName = 'ficheIaDirective';
    public ?string $moduleName = 'PkgGapp';
    protected array $yamlFields = ['reference', 'gapp_entity_id', 'scope', 'target_key', 'type_demande', 'statut', 'demande_concepteur', 'contexte_snapshot', 'reponse_ia', 'custom_work_approvals', 'sent_at', 'answered_at', 'applied_at'];

    /**
     * Colonnes recherchables et éditables par défaut pour FicheIaDirective.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'gapp_entity_id',
        'scope',
        'target_key',
        'type_demande',
        'statut',
        'demande_concepteur',
        'contexte_snapshot',
        'reponse_ia',
        'custom_work_approvals',
        'sent_at',
        'answered_at',
        'applied_at',
    ];

    protected array $index_with_relations = ['gappEntity'];
    protected array $manyToOneMeta = ['gappEntity' => 'name'];
    protected string $labelAttribute = 'reference';

    protected array $inlineEditableFields = [
        'gapp_entity_id',
        'scope',
        'target_key',
        'type_demande',
        'statut',
        'demande_concepteur',
    ];

    protected array $inlineFieldTypes = [
        'gapp_entity_id' => 'select',
        'scope' => 'string',
        'target_key' => 'string',
        'type_demande' => 'string',
        'statut' => 'string',
        'demande_concepteur' => 'text',
    ];

    /**
     * Constructeur de BaseFicheIaDirectiveService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgGapp::ficheIaDirective.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $gappEntityService = new GappEntityService();
        $gappEntityIds = $this->getAvailableFilterValues('gapp_entity_id');
        $gappEntities = $gappEntityService->getByIds($gappEntityIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgGapp::gappEntity.plural'),
            'gapp_entity_id',
            null,
            'name',
            $gappEntities
        );

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::ficheIaDirective.scope')),
            'field' => 'scope',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::ficheIaDirective.type_demande')),
            'field' => 'type_demande',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::ficheIaDirective.statut')),
            'field' => 'statut',
            'type' => 'String',
            'options' => [],
        ];
    }
}
