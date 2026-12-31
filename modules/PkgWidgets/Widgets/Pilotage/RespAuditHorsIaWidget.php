<?php

namespace Modules\PkgWidgets\Widgets\Pilotage;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\Providers\CentrePilotageStatsProvider;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget W-17 (Responsable de Formation) : Tableau d'Audit Externe Hors IA & Synthèse Formateurs.
 */
class RespAuditHorsIaWidget extends AbstractWidget
{
    public function defaultName(): string { return 'Audit Externe Hors IA & Formateurs'; }
    public function defaultLabel(): string { return 'Synthèse par groupe : validations formateurs, rattrapages et délais hors IA'; }
    public function defaultIcon(): string { return 'fas fa-shield-alt'; }
    public function defaultColorHex(): string { return '#f59e0b'; }
    public function defaultColorReference(): ?string { return 'warning'; }
    public function defaultType(): WidgetTypeEnum { return WidgetTypeEnum::TABLE; }
    public function defaultSection(): WidgetSectionEnum { return WidgetSectionEnum::PROGRESSION; }
    public function defaultOrder(): int { return 7; }
    public function defaultRoles(): array { return [Role::RESPONSABLE_FORMATION_ROLE]; }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        try {
            $stat = app(StatEngine::class)->resolve(
                CentrePilotageStatsProvider::KEY,
                $this->buildStatScope($user, $context)
            );
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $items = $stat->payload['audit_groupes'] ?? [];
        if (empty($items)) {
            return WidgetDataResult::aucunEnregistrement(__("Aucune donnée d'audit disponible sur ce périmètre."));
        }

        $rows = [];
        foreach ($items as $item) {
            $waitLabel = $item['avg_wait_minutes'] !== null
                ? self::formatDureeMinutes((int) $item['avg_wait_minutes'])
                : '—';

            $rows[] = [
                [
                    'type' => 'stack',
                    'title' => $item['groupe_code'],
                    'badges' => [
                        ['type' => 'badge', 'value' => __('Validations : :n', ['n' => $item['validations_count']]), 'bg' => 'success'],
                        ['type' => 'badge', 'value' => __('Rattrapage : :p%', ['p' => $item['taux_rattrapage_pct']]), 'bg' => $item['taux_rattrapage_pct'] > 20 ? 'warning' : 'secondary'],
                        ['type' => 'badge', 'value' => __('Aide : :p%', ['p' => $item['taux_besoin_aide_pct']]), 'bg' => 'info'],
                    ],
                ],
                [
                    'type' => 'badge',
                    'value' => __('Attente moy. : :w', ['w' => $waitLabel]),
                    'bg' => 'indigo',
                ],
            ];
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'has_actions_to_do' => count($rows) > 0,
            'columns' => [__('Groupe & Preuves Hors IA'), __('Délai')],
            'rows' => $rows,
        ]);
    }
}
