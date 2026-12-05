<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\Core\Services\SysColorService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\SituationPedagogiqueService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class ApprenantsEnBlocageWidget extends AbstractRealisationTacheWidget
{
    public function key(): string
    {
        return 'Apprenants en blocage';
    }

    public function defaultName(): string
    {
        return 'Apprenants en blocage';
    }

    public function defaultLabel(): string
    {
        return 'Liste des apprenants en situation de blocage';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-exclamation-triangle';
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

    public function defaultOrder(): int
    {
        return 15;
    }

    public function defaultRoles(): array
    {
        return [Role::ADMIN_ROLE, Role::FORMATEUR_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        $codes = SituationPedagogiqueService::SITUATION_WORKFLOW_MAP[SituationPedagogiqueService::SITUATION_BLOCAGE];

        $blockedTasks = $this->baseScopedQuery($user, $codes)
            ->with([
                'tache',
                'etatRealisationTache.sysColor',
                'realisationProjet.apprenant.groupes',
            ])
            ->latest('updated_at')
            ->get();

        // Conserver 1 ligne représentative (la plus récente) par apprenant bloqué
        $byApprenant = $blockedTasks->unique(
            static fn (RealisationTache $rt) => $rt->realisationProjet?->apprenant_id ?? ('rt-' . $rt->id)
        )->values();

        $colorService = app(SysColorService::class);
        $isAdmin = $user->hasRole(Role::ADMIN_ROLE);
        $columns = $isAdmin
            ? ['Apprenant', 'Groupe', 'Tâche', 'État', 'Depuis']
            : ['Apprenant', 'Tâche', 'État', 'Depuis'];

        $rows = $byApprenant->take(5)->map(function (RealisationTache $rt) use ($colorService, $isAdmin) {
            $apprenant = $rt->realisationProjet?->apprenant;
            $bgHex = $rt->etatRealisationTache?->sysColor?->hex ?? '#dc3545';
            $etatCell = [
                'type' => 'badge',
                'value' => $rt->etatRealisationTache?->nom ?? '—',
                'bg' => $bgHex,
                'color' => $colorService->getTextColorForBackground($bgHex),
            ];
            $depuis = $rt->updated_at ? $rt->updated_at->diffForHumans() : '—';

            if ($isAdmin) {
                $groupe = $apprenant?->groupes?->pluck('code')->implode(', ') ?: '—';

                return [
                    (string) ($apprenant ?? '—'),
                    $groupe,
                    (string) ($rt->tache?->titre ?? '—'),
                    $etatCell,
                    $depuis,
                ];
            }

            return [
                (string) ($apprenant ?? '—'),
                (string) ($rt->tache?->titre ?? '—'),
                $etatCell,
                $depuis,
            ];
        })->all();

        return [
            'count' => $byApprenant->count(),
            'columns' => $columns,
            'rows' => $rows,
            'link' => $this->safeRoute('realisationTaches.index'),
        ];
    }
}
