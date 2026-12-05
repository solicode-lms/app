<?php
// Gapp v3

namespace Modules\PkgWidgets\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

/**
 * Service de base généré par Gapp pour l'entité WidgetUtilisateur.
 *
 * @gapp-version V3
 */
class BaseWidgetUtilisateurService extends Base3Service
{
    /**
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'user_id',
        'widget_id',
        'titre',
        'sous_titre',
        'visible',
    ];

    protected array $index_with_relations = ['user', 'widget.model.sysModule', 'widget.sysColor', 'widget.roles'];
    protected array $booleanFields = ['visible'];
    protected array $manyToOneMeta = [
        'user' => 'name',
        'widget' => 'name',
    ];
    protected string $labelAttribute = 'titre';

    protected array $inlineEditableFields = [
        'ordre',
        'visible',
        'titre',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'string',
        'visible' => 'boolean',
        'titre' => 'string',
    ];

    public function __construct()
    {
        parent::__construct(new WidgetUtilisateur());
        $this->title = __('PkgWidgets::widgetUtilisateur.plural');
    }

    public function editableFieldsByRoles(): array
    {
        return [
            'user_id' => ['root'],
            'widget_id' => ['root'],
        ];
    }

    /**
     * Déclare les deux vues supportées : Vue Widgets (par défaut) et Vue Tableau.
     *
     * @return array<int, array{type: string, label: string, icon: string}>
     */
    public function getViewTypes(): array
    {
        return [
            [
                'type' => 'widgets',
                'label' => __('Vue Widgets'),
                'icon' => 'fas fa-th-large',
            ],
            [
                'type' => 'table',
                'label' => __('Vue Tableau'),
                'icon' => 'fas fa-table',
            ],
        ];
    }
}
