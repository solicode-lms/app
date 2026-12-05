<?php
// Gapp v3

namespace Modules\PkgWidgets\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgWidgets\Models\Widget;

/**
 * Service de base généré par Gapp pour l'entité Widget.
 *
 * @gapp-version V3
 */
class BaseWidgetService extends Base3Service
{
    /**
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'icon',
        'name',
        'label',
        'type',
        'section',
        'is_default_visible',
        'model_id',
        'sys_color_id',
        'reference',
    ];

    protected array $index_with_relations = ['model.sysModule', 'sysColor', 'roles'];
    protected array $manyToManyFields = ['roles'];
    protected array $booleanFields = ['is_default_visible'];
    protected array $manyToOneMeta = [
        'sysColor' => 'name',
        'model' => 'name',
    ];
    protected array $manyToManyMeta = [
        'roles' => 'name',
    ];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'ordre',
        'name',
        'type',
        'section',
        'is_default_visible',
        'sys_color_id',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'string',
        'name' => 'string',
        'type' => 'string',
        'section' => 'string',
        'is_default_visible' => 'boolean',
        'sys_color_id' => 'select',
    ];

    public function __construct()
    {
        parent::__construct(new Widget());
        $this->title = __('PkgWidgets::widget.plural');
    }
}
