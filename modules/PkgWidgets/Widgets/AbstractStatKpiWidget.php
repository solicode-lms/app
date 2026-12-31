<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\DTO\StatScope;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Throwable;

/**
 * Classe mère des 20 KPI de Tableau de bord (4 KPI × 5 Acteurs).
 * Consomme `StatEngine` (`PkgStatistiques`), expose `targetWidgets()` pour le clic KPI lazy-load
 * et gère uniformément les autorisations, erreurs et horodatages de fraîcheur.
 */
abstract class AbstractStatKpiWidget extends AbstractWidget
{
    abstract public function metricKey(): string;

    /**
     * Clés `widgets.reference` des widgets d'action associés à ce KPI (révélés au clic en mode auto).
     *
     * @return array<int, string>
     */
    public function targetWidgets(): array
    {
        return [];
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::CARD;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::KPI;
    }

    /**
     * Transforme le résultat `PkgStatistiques` en données de rendu `card.blade.php`.
     *
     * @return array<string, mixed>
     */
    abstract protected function formatCard(StatMetricResult $result, User $user, ?WidgetFilterContext $context): array;

    /**
     * Autorise ou bloque certains contextes (`apprenant`, `formateur`, etc.) avant résolution.
     *
     * @param  array<string, mixed>  $resolvedScope
     */
    protected function isScopeAllowed(array $resolvedScope): bool
    {
        return true;
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $resolvedScope = $this->resolveDataScope($user);
        if (!$this->isScopeAllowed($resolvedScope)) {
            return WidgetDataResult::accesInterdit();
        }

        if ($resolvedScope['is_formateur'] && empty($resolvedScope['formateur_id'])) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour calculer cet indicateur.'));
        }
        if ($resolvedScope['is_apprenant'] && empty($resolvedScope['apprenant_id'])) {
            return WidgetDataResult::nonCalculable(__('Profil apprenant manquant pour calculer cet indicateur.'));
        }

        try {
            $statScope = StatScope::fromDashboardContext($user, $resolvedScope, $this->activeFilterContext($context));
            $metricResult = app(StatEngine::class)->resolve($this->metricKey(), $statScope);
            $card = $this->formatCard($metricResult, $user, $context);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $card['target_widgets'] = $this->targetWidgets();
        $card['computed_at_label'] = $metricResult->computedAt->format('d/m/Y H:i');
        $card['regime'] = $metricResult->regime->value;

        return WidgetDataResult::disponible($card);
    }
}
