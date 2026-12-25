<?php
// Gapp v3



namespace Modules\Core\Services\Base;

use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\FeatureDomainService;

/**
 * Service de base généré par Gapp pour l'entité Feature.
 *
 * @gapp-version V3
 */
class BaseFeatureService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Feature.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'name',
        'description',
        'feature_domain_id',
        'reference',
    ];

    protected array $index_with_relations = ['featureDomain', 'permissions'];
    protected array $manyToManyFields = ['permissions'];
    protected array $manyToOneMeta = ['featureDomain' => 'name'];
    protected array $manyToManyMeta = ['permissions' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
        'feature_domain_id',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
        'feature_domain_id' => 'select',
    ];

    /**
     * Constructeur de BaseFeatureService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Feature());
        $this->title = __('Core::feature.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $featureDomainService = new FeatureDomainService();
        $featureDomainIds = $this->getAvailableFilterValues('feature_domain_id');
        $featureDomains = $featureDomainService->getByIds($featureDomainIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::featureDomain.plural'),
            'feature_domain_id',
            FeatureDomain::class,
            'name',
            $featureDomains
        );
    }
}
