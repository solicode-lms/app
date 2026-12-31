<?php

namespace Modules\PkgWidgets\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\SysColor;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Services\Base\BaseWidgetService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgWidgets\Widgets\WidgetRegistry;

/**
 * Service métier Widget : rendu par classe PHP (WidgetRegistry) et synchronisation sans CSV.
 */
class WidgetService extends BaseWidgetService
{
    protected array $index_with_relations = ['sysColor', 'roles'];

    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();

        $this->fieldsFilterable = array_merge([
            [
                'label' => __('PkgWidgets::widget.section'),
                'field' => 'section',
                'type' => 'Select',
                'placeholder' => __('Toutes sections'),
                'options' => WidgetSectionEnum::options(),
            ],
            [
                'label' => __('PkgWidgets::widget.type'),
                'field' => 'type',
                'type' => 'Select',
                'placeholder' => __('Tous types'),
                'options' => WidgetTypeEnum::options(),
            ],
            [
                'label' => __('PkgWidgets::widget.is_active'),
                'field' => 'is_active',
                'type' => 'Select',
                'placeholder' => __('Tous statuts'),
                'options' => [
                    ['id' => '1', 'label' => __('Actifs')],
                    ['id' => '0', 'label' => __('Inactifs')],
                ],
            ],
        ], $this->fieldsFilterable);

        $sysColorIds = $this->getAvailableFilterValues('sys_color_id');
        $sysColors = SysColor::whereIn('id', $sysColorIds)->get();
        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::sysColor.plural'),
            'sys_color_id',
            SysColor::class,
            'name',
            $sysColors
        );
    }

    public function getIndexStats(): array
    {
        $stats = parent::getIndexStats();

        $countsByType = $this->model->newQuery()
            ->withoutGlobalScope('dynamicAttributes')
            ->select('type', DB::raw('COUNT(*) as aggregate'))
            ->whereNotNull('type')
            ->groupBy('type')
            ->pluck('aggregate', 'type');

        foreach (WidgetTypeEnum::cases() as $case) {
            $count = (int) ($countsByType[$case->value] ?? 0);
            if ($count > 0) {
                $stats[] = [
                    'icon' => 'fas fa-cubes',
                    'label' => $case->label(),
                    'code' => 'type_' . $case->value,
                    'value' => $count,
                    'filterField' => 'type',
                    'filterValue' => $case->value,
                ];
            }
        }

        $countsBySection = $this->model->newQuery()
            ->withoutGlobalScope('dynamicAttributes')
            ->select('section', DB::raw('COUNT(*) as aggregate'))
            ->whereNotNull('section')
            ->groupBy('section')
            ->pluck('aggregate', 'section');

        foreach (WidgetSectionEnum::cases() as $sectionCase) {
            $sectionCount = (int) ($countsBySection[$sectionCase->value] ?? 0);
            if ($sectionCount > 0) {
                $stats[] = [
                    'icon' => $sectionCase->icon(),
                    'label' => $sectionCase->label(),
                    'code' => 'section_' . $sectionCase->value,
                    'value' => $sectionCount,
                    'filterField' => 'section',
                    'filterValue' => $sectionCase->value,
                ];
            }
        }

        return $stats;
    }

    /**
     * Charge automatiquement dans la table `widgets` tous les handlers enregistrés dans `WidgetRegistry`.
     * Idempotent : conserve les personnalisations administrateur existantes.
     *
     * @return array{created: int, existing: int, total: int}
     */
    public function syncFromRegistry(): array
    {
        $handlers = WidgetRegistry::all();
        $colorsByRef = SysColor::pluck('id', 'reference')->all();
        $rolesByName = Role::pluck('id', 'name')->all();

        $created = 0;
        $existing = 0;

        foreach ($handlers as $key => $handler) {
            $widget = Widget::where('reference', $key)->first();
            if ($widget) {
                $existing++;
                continue;
            }

            $colorRef = $handler->defaultColorReference();
            $widget = Widget::create([
                'reference' => $key,
                'name' => $handler->defaultName(),
                'label' => $handler->defaultLabel(),
                'definition_metier' => $handler->defaultDefinitionMetier(),
                'formule_label' => $handler->defaultFormuleLabel(),
                'icon' => $handler->defaultIcon(),
                'ordre' => $handler->defaultOrder(),
                'type' => $handler->defaultType()->value,
                'section' => $handler->defaultSection()->value,
                'is_default_visible' => true,
                'is_active' => false,
                'sys_color_id' => $colorRef ? ($colorsByRef[$colorRef] ?? null) : null,
            ]);

            $roleIds = array_values(array_filter(array_map(
                static fn(string $roleName) => $rolesByName[$roleName] ?? null,
                $handler->defaultRoles()
            )));
            if (!empty($roleIds)) {
                $widget->roles()->sync($roleIds);
            }

            $created++;
        }

        return [
            'created' => $created,
            'existing' => $existing,
            'total' => count($handlers),
        ];
    }

    /**
     * Rend un widget via sa classe PHP enregistrée dans `WidgetRegistry`.
     *
     * @return array{type: string, col_class: string, html: string, auto_mode?: bool, has_actions_to_do?: bool, auto_hidden?: bool}
     */
    public function renderWidget(Widget $widget, ?WidgetUtilisateur $preference, User $user, ?WidgetFilterContext $context = null, bool $isPreviewMode = false, bool $forceShow = false): array
    {
        $handler = WidgetRegistry::find((string) $widget->reference);
        if (!$handler) {
            $resolvedType = $widget->type instanceof WidgetTypeEnum
                ? $widget->type
                : (WidgetTypeEnum::tryFrom((string) $widget->type) ?? WidgetTypeEnum::CARD);

            return [
                'type' => $resolvedType->value,
                'col_class' => $resolvedType->colClass(),
                'html' => view('PkgWidgets::widget.types.error', [
                    'widget' => $widget,
                    'widgetSlug' => $widget->slug,
                    'widgetReference' => (string) ($widget->reference ?? ''),
                    'title' => $preference?->titre ?: $widget->name,
                    'errorMessage' => __('Aucun handler PHP trouvé pour la clé :key.', ['key' => $widget->reference]),
                    'isPreviewMode' => $isPreviewMode,
                ])->render(),
                'auto_mode' => false,
                'has_actions_to_do' => true,
                'auto_hidden' => false,
            ];
        }

        return $handler->render($widget, $preference, $user, $context, $isPreviewMode, $forceShow);
    }

    public function getViewTypes(): array
    {
        return [
            [
                'type' => 'table',
                'label' => 'Vue Tableau',
                'icon' => 'fas fa-table',
            ],
            [
                'type' => 'widgets',
                'label' => 'Vue Widgets',
                'icon' => 'fas fa-th-large',
            ],
        ];
    }
}
