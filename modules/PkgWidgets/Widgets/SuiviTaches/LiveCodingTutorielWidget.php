<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;


use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Throwable;

/**
 * Widget W-05 : Suivi du Live Coding / Tutoriel collectif et validation vers pairs.
 */
class LiveCodingTutorielWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Live Coding & Tutoriel';
    }

    public function defaultLabel(): string
    {
        return 'Live Coding collectif en cours';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Affiche l\'avancement vers le seuil de Live Coding (hors PAUSED/NOT_VALIDATED/ABSENT), l\'apprenant désigné et le bouton de validation collective.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Taux = (Tâches soumises ou validées) / (Tâches actives hors PAUSED, NOT_VALIDATED, ABSENT) >= seuil';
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
        return WidgetTypeEnum::TABLE;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::SUIVI_TACHES;
    }

    public function defaultCrudRoute(): ?string
    {
        return $this->safeRoute('tacheAffectations.index');
    }

    public function defaultOrder(): int
    {
        return 5;
    }

    public function defaultRoles(): array
    {
        return [
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::APPRENANT_ROLE,
            Role::ADMIN_ROLE,
            'root',
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        $isFormateur = $isAdmin || $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);
        $formateurId = ($isFormateur && !$isAdmin) ? $user->formateur?->id : null;
        $apprenantId = (!$isFormateur && $user->hasRole(Role::APPRENANT_ROLE)) ? $user->apprenant?->id : null;

        if (!$isFormateur && !$apprenantId) {
            return WidgetDataResult::nonCalculable(__('Profil apprenant manquant pour afficher les Live Codings.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $stats = app(TacheAffectationService::class)->getLiveCodingTutorielActif($formateurId, $apprenantId, $scopeFilters);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if (!$stats['has_live_coding_tasks'] || empty($stats['items'])) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun Live Coding actif ou amorcé sur ce périmètre.'));
        }

        $rows = [];
        foreach ($stats['items'] as $item) {
            $statutCell = $item['is_collectif_valide']
                ? ['type' => 'badge', 'value' => 'Live Coding validé', 'bg' => '#28a745', 'color' => '#ffffff']
                : ($item['is_running'] && $isFormateur && !empty($item['selected_realisation_tache_id'])
                    ? [
                        'type' => 'action',
                        'label' => __('Valider Live Coding'),
                        'icon' => 'fas fa-check-double',
                        'class' => 'aui-btn aui-btn-xs aui-btn-success-soft',
                        'url' => route('realisationTaches.validerLiveCodingTutoriel', ['id' => $item['selected_realisation_tache_id']]),
                    ]
                    : [
                        'type' => 'badge',
                        'value' => $item['seuil_atteint']
                            ? __('Seuil atteint (:s%)', ['s' => $item['seuil']])
                            : __('En progression (< :s%)', ['s' => $item['seuil']]),
                        'bg' => $item['seuil_atteint'] ? '#6f42c1' : '#6c757d',
                        'color' => '#ffffff',
                    ]);

            $tacheCell = [
                'type' => 'stack',
                'title' => $item['tache_titre'],
            ];
            if (!empty($item['projet_titre'])) {
                $tacheCell['meta_items'] = [[
                    'kind' => 'project',
                    'icon' => 'fas fa-folder-open',
                    'label' => $item['projet_titre'],
                ]];
            }

            $rows[] = [
                $tacheCell,
                ['type' => 'progress', 'value' => (int) round($item['progression'])],
                $item['selected_apprenant_nom'] ?? __('En attente de sélection'),
                $statutCell,
            ];
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'columns' => [__('Tâche Live Coding'), __('Avancement'), __('Apprenant choisi'), __('Statut / Action')],
            'rows' => $rows,
        ]);
    }
}
