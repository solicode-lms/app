<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget KPI d'encadrement Formateur : progression vers Live Coding et compteurs P1 / P2.
 */
class EncadrementTacheKpiWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'KPI Encadrement & Live Coding';
    }

    public function defaultLabel(): string
    {
        return 'Progression vers Live Coding';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Affiche le taux de progression vers le seuil Live Coding (hors ABSENT et PAUSED) ainsi que le volume de tâches P1 et P2 à évaluer.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'X % / Seuil % · N / M vers Live Coding · P1 : X | P2 : Y à valider';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-laptop-code';
    }

    public function defaultColorHex(): string
    {
        return '#6f42c1';
    }

    public function defaultColorReference(): ?string
    {
        return 'purple';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::CARD;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::KPI;
    }

    public function defaultOrder(): int
    {
        return 3;
    }

    public function defaultRoles(): array
    {
        return [
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::RESPONSABLE_FORMATION_ROLE,
            'root',
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $scope = $this->resolveDataScope($user);
        if ($scope['is_apprenant']) {
            return WidgetDataResult::accesInterdit();
        }
        $formateurId = $scope['formateur_id'];

        if ($scope['is_formateur'] && !$formateurId) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour calculer le KPI d’encadrement.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $tacheAffectationService = app(TacheAffectationService::class);
            $lcStats = $tacheAffectationService->getLiveCodingTutorielActif($formateurId, null, $scopeFilters);
            if (empty($lcStats['items'])) {
                $lcStats = $tacheAffectationService->getEncadrementTachesActives($formateurId, $scopeFilters);
            }
            $evalStats = app(RealisationTacheService::class)->getTachesAEvaluer($formateurId, $scopeFilters);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $firstItem = $lcStats['items'][0] ?? null;
        if (!$firstItem && ($evalStats['total'] ?? 0) === 0) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune tâche d’encadrement ni évaluation en attente.'));
        }

        $progression = $firstItem ? (int) round((float) $firstItem['progression']) : 0;
        $seuil = $firstItem ? (int) $firstItem['seuil'] : 50;
        $realisees = $firstItem ? (int) $firstItem['realisees_count'] : 0;
        $actives = $firstItem ? (int) $firstItem['actives_count'] : 0;
        $isEncadrementActif = ($firstItem['mode'] ?? 'live_coding_n1') === 'encadrement_actif';
        $p1 = (int) ($evalStats['p1_count'] ?? 0);
        $p2 = (int) ($evalStats['p2_count'] ?? 0);

        return WidgetDataResult::disponible([
            'display' => $isEncadrementActif
                ? ($progression . ' %')
                : ($progression . ' % / ' . $seuil . ' %'),
            'highlight' => $isEncadrementActif
                ? ($realisees . ' / ' . $actives . ' · ' . ($firstItem['tache_titre'] ?? __('Encadrement actif')))
                : ($realisees . ' / ' . $actives . ' vers Live Coding'),
            'note' => 'P1 : ' . $p1 . ' | P2 : ' . $p2 . ' à valider',
            'link' => $this->safeRoute('realisationTaches.index'),
        ]);
    }
}
