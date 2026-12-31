<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;


use Modules\PkgWidgets\Widgets\AbstractRealisationTacheWidget;
use Modules\Core\Services\SysColorService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class TachesEnCoursWidget extends AbstractRealisationTacheWidget
{
    public function defaultName(): string
    {
        return 'Tâches en cours';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-tasks';
    }

    public function defaultColorHex(): string
    {
        return '#17a2b8';
    }

    public function defaultColorReference(): ?string
    {
        return 'info';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::TABLE;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::SUIVI_TACHES;
    }

    public function defaultOrder(): int
    {
        return 43;
    }

    public function defaultRoles(): array
    {
        return [Role::APPRENANT_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        $query = $this->baseScopedQuery($user, WorkflowTacheEnum::IN_PROGRESS->value)
            ->with([
                'tache.projet',
                'etatRealisationTache.sysColor',
                'realisationProjet.affectationProjet.groupe',
                'realisationProjet.affectationProjet.projet',
                'realisationProjet.apprenant',
            ])
            ->latest('updated_at');

        $totalCount = (clone $query)->count();
        $items = $query->limit(3)->get();
        $colorService = app(SysColorService::class);
        $isApprenant = $this->resolveDataScope($user)['is_apprenant'];

        $columns = $isApprenant
            ? [__('Tâche & Projet'), __('Action')]
            : ['Apprenant', 'Groupe', 'Projet', 'Tâche'];

        $rows = $items->map(function (RealisationTache $rt) use ($user, $colorService, $isApprenant) {
            if ($isApprenant) {
                $bgHex = $rt->etatRealisationTache?->sysColor?->hex ?? '#6c757d';
                $projetTitre = $rt->tache?->projet?->titre ?? $rt->realisationProjet?->affectationProjet?->projet?->titre;

                $stackCell = [
                    'type' => 'stack',
                    'title' => $rt->tache?->titre ?? '—',
                    'badges' => [[
                        'type' => 'badge',
                        'value' => $rt->etatRealisationTache?->nom ?? '—',
                        'bg' => $bgHex,
                        'color' => $colorService->getTextColorForBackground($bgHex),
                    ]],
                ];
                if (!empty($projetTitre)) {
                    $stackCell['meta_items'] = [[
                        'kind' => 'project',
                        'icon' => 'fas fa-folder-open',
                        'label' => $projetTitre,
                    ]];
                }

                $aideUrl = $this->safeAuthorizedRoute(
                    $user,
                    'realisationTaches.demanderAideRemediation',
                    ['id' => $rt->id],
                    ['owner_apprenant_user_id' => $rt->realisationProjet?->apprenant?->user_id]
                );

                $actionItems = [];
                if ($aideUrl !== null) {
                    $actionItems[] = [
                        'type' => 'action',
                        'label' => __('Demander aide'),
                        'icon' => 'fas fa-life-ring',
                        'class' => 'aui-btn aui-btn-xs aui-btn-danger-soft',
                        'url' => $aideUrl,
                    ];
                }

                return [
                    $stackCell,
                    [
                        'type' => 'actions',
                        'items' => $actionItems,
                    ],
                ];
            }

            return [
                (string) ($rt->realisationProjet?->apprenant ?? '—'),
                (string) ($rt->realisationProjet?->affectationProjet?->groupe ?? '—'),
                $rt->tache?->projet?->titre ?? '—',
                $rt->tache?->titre ?? '—',
            ];
        })->all();

        return [
            'count' => $totalCount,
            'columns' => $columns,
            'rows' => $rows,
            'link' => $this->safeAuthorizedRoute($user, 'realisationTaches.index'),
        ];
    }
}
