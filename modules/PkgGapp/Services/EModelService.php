<?php

namespace Modules\PkgGapp\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Services\Base\BaseEModelService;

/**
 * Service métier EModel — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class EModelService extends BaseEModelService
{
    /**
     * Enrichit la sérialisation avec l'icône et l'analyse des personnalisations réelles.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        $analysis = app(CrudCustomizationAnalyzerService::class)->inspectModel($item);

        $data['icone'] = $item->icone ?: $item->getIcone();

        return array_merge($data, $analysis);
    }

    /**
     * Ajoute les badges statistiques cliquables V3, V1, Affichage et Traitement personnalisé.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getIndexStats(): array
    {
        $stats = parent::getIndexStats();
        $analyzer = app(CrudCustomizationAnalyzerService::class);
        $models = EModel::with('ePackage')->get();

        $v3Count = 0;
        $v1Count = 0;
        $affichageCount = 0;
        $traitementCount = 0;

        foreach ($models as $model) {
            $info = $analyzer->inspectModel($model);
            if ($info['gapp_mode'] === 'V3') {
                $v3Count++;
            } elseif ($info['gapp_mode'] === 'V1') {
                $v1Count++;
            }
            if ($info['affichage_custom']) {
                $affichageCount++;
            }
            if ($info['traitement_custom']) {
                $traitementCount++;
            }
        }

        $stats[] = [
            'icon' => 'fas fa-bolt',
            'label' => __('V3'),
            'code' => 'mode_v3',
            'value' => $v3Count,
            'filterField' => 'gapp_mode',
            'filterValue' => 'V3',
        ];
        $stats[] = [
            'icon' => 'fas fa-history',
            'label' => __('V1'),
            'code' => 'mode_v1',
            'value' => $v1Count,
            'filterField' => 'gapp_mode',
            'filterValue' => 'V1',
        ];
        $stats[] = [
            'icon' => 'fas fa-paint-brush',
            'label' => __('Affichage personnalisé'),
            'code' => 'affichage_custom',
            'value' => $affichageCount,
            'filterField' => 'affichage_custom',
            'filterValue' => '1',
        ];
        $stats[] = [
            'icon' => 'fas fa-cogs',
            'label' => __('Traitement personnalisé'),
            'code' => 'traitement_custom',
            'value' => $traitementCount,
            'filterField' => 'traitement_custom',
            'filterValue' => '1',
        ];

        return $stats;
    }

    /**
     * Supporte les filtres virtuels issus des badges statistiques (gapp_mode, affichage_custom, traitement_custom).
     */
    public function filter(Builder $builder, $model, array $filterVariables): void
    {
        $virtualKeys = ['gapp_mode', 'affichage_custom', 'traitement_custom'];
        $virtualFilters = [];
        $dbFilters = [];

        foreach ($filterVariables as $key => $value) {
            if (in_array($key, $virtualKeys, true)) {
                if ($value !== null && $value !== '') {
                    $virtualFilters[$key] = $value;
                }
            } else {
                $dbFilters[$key] = $value;
            }
        }

        parent::filter($builder, $model, $dbFilters);

        if (empty($virtualFilters)) {
            return;
        }

        $analyzer = app(CrudCustomizationAnalyzerService::class);
        $matchingIds = EModel::with('ePackage')->get()
            ->filter(static function (EModel $m) use ($analyzer, $virtualFilters): bool {
                $info = $analyzer->inspectModel($m);
                if (isset($virtualFilters['gapp_mode']) && strtoupper((string) $virtualFilters['gapp_mode']) !== $info['gapp_mode']) {
                    return false;
                }
                if (isset($virtualFilters['affichage_custom']) && ((bool) $virtualFilters['affichage_custom']) !== (bool) $info['affichage_custom']) {
                    return false;
                }
                if (isset($virtualFilters['traitement_custom']) && ((bool) $virtualFilters['traitement_custom']) !== (bool) $info['traitement_custom']) {
                    return false;
                }

                return true;
            })
            ->pluck('id')
            ->all();

        $builder->whereIn('e_models.id', empty($matchingIds) ? [-1] : $matchingIds);
    }
}
