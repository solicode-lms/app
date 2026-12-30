<?php

namespace Modules\PkgWidgets\Widgets\Planning;


use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Throwable;

/**
 * Widget W-02 : Séances de formation non clôturées et actions directes de clôture.
 */
class SeancesNonFermeesWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Séances non fermées';
    }

    public function defaultLabel(): string
    {
        return 'Séances à vérifier et clôturer';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Recense les séances passées ou du jour non clôturées (est_cloturee = 0) et signale les retards supérieurs à 24h.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Séances où date_seance <= aujourd\'hui et est_cloturee = 0 (alerte > 24h après fin de créneau)';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-door-open';
    }

    public function defaultColorHex(): string
    {
        return '#ffc107';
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

    public function defaultCrudRoute(): ?string
    {
        return $this->safeRoute('seanceFormations.index');
    }

    public function defaultOrder(): int
    {
        return 2;
    }

    public function defaultRoles(): array
    {
        return [
            Role::SURVEILLANT_GENERAL_ROLE,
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
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour afficher vos séances ouvertes.'));
        }

        try {
            $ctx = $this->activeFilterContext($context);
            $groupeIds = $ctx ? $ctx->resolveGroupeIdsIncludingProjet() : null;
            $stats = app(SeanceFormationService::class)->getSeancesNonFermees($formateurId, null, $groupeIds);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if ($stats['total_non_fermees'] === 0) {
            return WidgetDataResult::aucunEnregistrement(__('Toutes les séances jusqu\'à aujourd\'hui sont clôturées.'));
        }

        $rows = [];
        $rowClasses = [];
        $rowFilters = [];
        $over24hCount = 0;
        $aVerifierRowsCount = 0;

        foreach ($stats['items'] as $index => $item) {
            $rowClasses[$index] = $item['is_over_24h'] ? 'aui-table-row-danger' : '';
            $tags = [];
            if (!empty($item['is_over_24h'])) {
                $tags[] = 'over_24h';
                $over24hCount++;
            }
            if ((int) ($item['a_verifier_count'] ?? 0) > 0) {
                $tags[] = 'a_verifier';
                $aVerifierRowsCount++;
            }
            $rowFilters[$index] = $tags;

            $statutBadge = $item['is_over_24h']
                ? ['type' => 'badge', 'value' => __('Retard > 24h (:duree)', ['duree' => self::formatDureeHeures((float) ($item['hours_elapsed'] ?? 0))]), 'bg' => '#dc3545', 'color' => '#ffffff']
                : ($item['is_passee']
                    ? ['type' => 'badge', 'value' => __('Terminée — à clôturer'), 'bg' => '#ffc107', 'color' => '#212529']
                    : ['type' => 'badge', 'value' => __('En cours'), 'bg' => '#17a2b8', 'color' => '#ffffff']);

            $authCtx = [
                'owner_formateur_id' => $item['formateur_id'] ?? null,
            ];
            $actions = [];
            if ($item['a_verifier_count'] > 0 && ($validerUrl = $this->safeAuthorizedRoute($user, 'seanceFormations.validerConfirmes', ['id' => $item['id']], $authCtx))) {
                $actions[] = [
                    'type' => 'action',
                    'label' => __('Valider confirmés'),
                    'icon' => 'fas fa-check',
                    'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                    'url' => $validerUrl,
                ];
            }
            if ($cloturerUrl = $this->safeAuthorizedRoute($user, 'seanceFormations.cloturer', ['id' => $item['id']], $authCtx)) {
                $actions[] = [
                    'type' => 'action',
                    'label' => __('Clôturer'),
                    'icon' => 'fas fa-lock',
                    'class' => 'aui-btn aui-btn-xs aui-btn-danger-soft',
                    'url' => $cloturerUrl,
                ];
            }

            $rows[] = [
                $item['date_seance'] . ' · ' . $item['code_seance'],
                $item['groupe_nom'],
                (string) $item['a_verifier_count'],
                $statutBadge,
                ['type' => 'actions', 'items' => $actions],
            ];
        }

        $indicators = [
            ['label' => __('Total'), 'value' => (int) $stats['total_non_fermees'], 'bg' => '#e9ecef', 'color' => '#212529', 'filter_key' => 'all'],
        ];
        if ($over24hCount > 0) {
            $indicators[] = ['label' => __('Retard > 24h'), 'value' => $over24hCount, 'bg' => '#dc3545', 'color' => '#ffffff', 'filter_key' => 'over_24h'];
        }
        if ($aVerifierRowsCount > 0) {
            $indicators[] = ['label' => __('À vérifier'), 'value' => $aVerifierRowsCount, 'bg' => '#17a2b8', 'color' => '#ffffff', 'filter_key' => 'a_verifier'];
        }

        return WidgetDataResult::disponible([
            'count' => $stats['total_non_fermees'],
            'indicators' => $indicators,
            'columns' => [__('Date / Séance'), __('Groupe'), __('À vérifier'), __('Statut'), __('Actions')],
            'rows' => $rows,
            'row_classes' => $rowClasses,
            'row_filters' => $rowFilters,
        ]);
    }
}
