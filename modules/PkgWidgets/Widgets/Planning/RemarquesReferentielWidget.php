<?php

namespace Modules\PkgWidgets\Widgets\Planning;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\Providers\CoordReferentielStatsProvider;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget W-10 Coordinateur Pédagogique : Remarques & Discussions ouvertes (Session, UA, Tutoriel).
 */
class RemarquesReferentielWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Remarques & Discussions Référentiel';
    }

    public function defaultLabel(): string
    {
        return 'Remarques ouvertes à répondre sur Sessions, UA et Tutoriels';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Centralise les remarques et discussions ouvertes par les formateurs sur les Sessions de formation, les Unités d’apprentissage (UA) et les Tutoriels afin de répondre et statuer rapidement.';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-comments';
    }

    public function defaultColorHex(): string
    {
        return '#f59e0b';
    }

    public function defaultColorReference(): ?string
    {
        return 'warning';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::TABLE;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::PLANNING;
    }

    public function defaultOrder(): int
    {
        return 5;
    }

    public function defaultRoles(): array
    {
        return [Role::COORDINATEUR_PEDAGOGIQUE_ROLE];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        try {
            $stat = app(StatEngine::class)->resolve(
                CoordReferentielStatsProvider::KEY,
                $this->buildStatScope($user, $context)
            );
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $items = $stat->payload['discussions'] ?? [];
        $summary = $stat->payload['summary'] ?? [];

        if (empty($items)) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune remarque ouverte sur les Sessions, UA ou Tutoriels.'));
        }

        $canOpenDiscussions = $this->canAccessRoute($user, 'discussions.workspace');
        $rows = [];
        $rowFilters = [];

        foreach ($items as $item) {
            $targetBadge = match ($item['target_key'] ?? '') {
                'session' => ['label' => __('Session'), 'bg' => 'indigo'],
                'ua' => ['label' => __('UA'), 'bg' => 'orange'],
                'tuto' => ['label' => __('Tutoriel'), 'bg' => 'info'],
                default => ['label' => __('Référentiel'), 'bg' => 'secondary'],
            };

            $badges = [
                ['type' => 'badge', 'value' => $targetBadge['label'], 'bg' => $targetBadge['bg']],
            ];
            if (!empty($item['reunion_demandee'])) {
                $badges[] = ['type' => 'badge', 'value' => __('Réunion demandée'), 'bg' => 'danger'];
            }

            $actionItems = [];
            if ($canOpenDiscussions) {
                $actionItems[] = [
                    'type' => 'event',
                    'event' => 'gapp:open-discussions',
                    'label' => __('Répondre'),
                    'icon' => 'fas fa-reply',
                    'class' => 'aui-btn aui-btn-xs aui-btn-primary',
                    'detail' => [
                        'channel' => 'dashboard-discussions',
                        'context_type' => $item['context_type'],
                        'context_id' => $item['context_id'],
                        'discussable_type' => $item['discussable_type'],
                        'discussable_id' => $item['discussable_id'],
                        'title' => $item['titre'],
                    ],
                ];
            }

            $rows[] = [
                [
                    'type' => 'stack',
                    'title' => $item['titre'],
                    'badges' => $badges,
                    'subtitle' => __('Par :auteur', ['auteur' => $item['auteur_nom']]),
                ],
                [
                    'type' => 'actions',
                    'items' => $actionItems,
                ],
            ];
            $rowFilters[] = array_values(array_filter([
                $item['target_key'] ?? null,
                !empty($item['reunion_demandee']) ? 'reunion' : null,
            ]));
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'has_actions_to_do' => count($rows) > 0,
            'columns' => [__('Remarque / Cible'), __('Actions')],
            'rows' => $rows,
            'row_filters' => $rowFilters,
            'indicators' => [
                ['label' => __('Toutes'), 'value' => count($rows), 'bg' => 'secondary', 'filter_key' => 'all'],
                ['label' => __('Sessions'), 'value' => (int) ($summary['discussions_session_count'] ?? 0), 'bg' => 'indigo', 'filter_key' => 'session'],
                ['label' => __('UA'), 'value' => (int) ($summary['discussions_ua_count'] ?? 0), 'bg' => 'orange', 'filter_key' => 'ua'],
                ['label' => __('Tutos'), 'value' => (int) ($summary['discussions_tuto_count'] ?? 0), 'bg' => 'info', 'filter_key' => 'tuto'],
            ],
            'link' => $this->safeAuthorizedRoute($user, 'discussions.index'),
        ]);
    }
}
