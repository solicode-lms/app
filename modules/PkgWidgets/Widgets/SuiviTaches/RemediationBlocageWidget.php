<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;


use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Throwable;

/**
 * Widget W-06 : File de remédiation & blocages (Formateur) + self-service aide/reprise (Apprenant).
 */
class RemediationBlocageWidget extends AbstractWidget
{
    public function defaultGuideAnchor(): ?string
    {
        return 'besoin-aide-libre';
    }

    public function defaultName(): string
    {
        return 'Remédiation & Blocages';
    }

    public function defaultLabel(): string
    {
        return 'Apprenants à accompagner (Remédiation / Inactivité)';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Regroupe les tâches EN_REMEDIATION (bascule auto post-Live Coding et demandes volontaires) et les inactivités en séance ; permet aussi à l\'apprenant de demander de l\'aide ou de reprendre après absence.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'EN_REMEDIATION (auto > seuil_blocage_minutes ou demande apprenant) + Inactifs séance sans activité';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-hands-helping';
    }

    public function defaultColorHex(): string
    {
        return '#dc3545';
    }

    public function defaultColorReference(): ?string
    {
        return 'danger';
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
        return $this->safeRoute('realisationTaches.index');
    }

    public function defaultOrder(): int
    {
        return 6;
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

        if (!$isFormateur && $user->hasRole(Role::APPRENANT_ROLE)) {
            return $this->buildApprenantResult($user, $context);
        }

        $formateurId = $isAdmin ? null : $user->formateur?->id;
        if (!$isAdmin && !$formateurId) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour charger les remédiations.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $stats = app(RealisationTacheService::class)->getRemediationEtBlocages($formateurId, $scopeFilters);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if ($stats['total'] === 0) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun apprenant en remédiation ou blocage actuellement.'));
        }

        $rows = array_map(static function (array $item): array {
            $sourceBg = match ($item['source']) {
                'Auto post-Validation Live Coding' => '#dc3545',
                'Demande Apprenant' => '#fd7e14',
                default => '#6c757d',
            };

            return [
                $item['apprenant_nom'],
                $item['tache_titre'],
                ['type' => 'badge', 'value' => $item['source'], 'bg' => $sourceBg, 'color' => '#ffffff'],
                [
                    'type' => 'link',
                    'label' => $item['duree_label'] ? __('Accompagner (:d)', ['d' => $item['duree_label']]) : __('Accompagner'),
                    'external' => true,
                    'url' => route('realisationTaches.index', ['contextKey' => 'realisationTache.index', 'action' => 'edit', 'id' => $item['realisation_tache_id']]),
                ],
            ];
        }, $stats['items']);

        return WidgetDataResult::disponible([
            'count' => $stats['total'],
            'columns' => [__('Apprenant'), __('Tâche'), __('Origine'), __('Action')],
            'rows' => $rows,
        ]);
    }

    private function buildApprenantResult(User $user, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        $apprenantId = $user->apprenant?->id;
        if (!$apprenantId) {
            return WidgetDataResult::nonCalculable(__('Profil apprenant manquant pour afficher vos tâches d\'accompagnement.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $tachesQuery = RealisationTache::query()
                ->with(['tache', 'etatRealisationTache.workflowTache', 'realisationProjet.affectationProjet.projet'])
                ->whereHas('realisationProjet', fn ($q) => $q->where('apprenant_id', $apprenantId))
                ->whereHas('etatRealisationTache.workflowTache', function ($q) {
                    $q->whereIn('code', ['TODO', 'IN_PROGRESS', 'PAUSED', 'REVISION_NECESSAIRE', 'ABSENT', 'EN_REMEDIATION']);
                });

            if (!empty($scopeFilters['projet_ids'])) {
                $tachesQuery->whereHas('realisationProjet.affectationProjet', fn ($q) => $q->whereIn('projet_id', $scopeFilters['projet_ids']));
            }

            $taches = $tachesQuery
                ->orderBy('id')
                ->limit(10)
                ->get();
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if ($taches->isEmpty()) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune tâche active nécessitant reprise ou aide.'));
        }

        $rows = [];
        foreach ($taches as $rt) {
            $code = optional($rt->etatRealisationTache?->workflowTache)->code;
            $action = match ($code) {
                'ABSENT' => [
                    'type' => 'action',
                    'label' => __('Reprendre en cours'),
                    'icon' => 'fas fa-play',
                    'class' => 'btn btn-xs btn-primary',
                    'url' => route('realisationTaches.reprendreDepuisAbsent', ['id' => $rt->id]),
                ],
                'EN_REMEDIATION' => [
                    'type' => 'badge',
                    'value' => __('Aide demandée (EN_REMEDIATION)'),
                    'bg' => '#fd7e14',
                    'color' => '#ffffff',
                ],
                default => [
                    'type' => 'action',
                    'label' => __('Demander aide'),
                    'icon' => 'fas fa-life-ring',
                    'class' => 'btn btn-xs btn-outline-danger',
                    'url' => route('realisationTaches.demanderAideRemediation', ['id' => $rt->id]),
                ],
            };

            $rows[] = [
                $rt->tache?->titre ?? 'Tâche',
                $rt->realisationProjet?->affectationProjet?->projet?->titre ?? '-',
                ['type' => 'badge', 'value' => $rt->etatRealisationTache?->nom ?? $code, 'bg' => '#6c757d', 'color' => '#ffffff'],
                $action,
            ];
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'columns' => [__('Ma tâche'), __('Projet'), __('État'), __('Action rapide')],
            'rows' => $rows,
        ]);
    }
}
