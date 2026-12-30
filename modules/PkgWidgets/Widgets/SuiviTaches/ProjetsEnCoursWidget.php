<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;


use Modules\PkgWidgets\Widgets\AbstractWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Modules\Core\Services\SysColorService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class ProjetsEnCoursWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Projet en cours';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-laptop';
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
        return 39;
    }

    public function defaultRoles(): array
    {
        return [Role::APPRENANT_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        $query = RealisationProjet::query()
            ->with([
                'affectationProjet.projet',
                'affectationProjet.groupe',
                'apprenant',
                'etatsRealisationProjet.sysColor',
            ])
            ->leftJoin('etats_realisation_projets as erp', 'realisation_projets.etats_realisation_projet_id', '=', 'erp.id')
            ->select('realisation_projets.*')
            ->orderByDesc('erp.ordre');

        if ($user->hasRole(Role::APPRENANT_ROLE)) {
            $query->where('realisation_projets.apprenant_id', $user->apprenant?->id ?? -1);
        } elseif ($user->hasRole(Role::FORMATEUR_ROLE) && !$user->hasRole(Role::RESPONSABLE_FORMATION_ROLE)) {
            $formateurId = $user->formateur?->id ?? -1;
            $query->whereHas('affectationProjet.projet', fn (Builder $q) => $q->where('formateur_id', $formateurId));
        }

        $scope = $this->activeFilterContext()?->toScopeFilters() ?? [];
        if (!empty($scope['groupe_ids'])) {
            $query->whereHas('affectationProjet', fn (Builder $q) => $q->whereIn('groupe_id', $scope['groupe_ids']));
        }
        if (!empty($scope['projet_ids'])) {
            $query->whereHas('affectationProjet', fn (Builder $q) => $q->whereIn('projet_id', $scope['projet_ids']));
        }

        $totalCount = (clone $query)->toBase()->getCountForPagination();
        $items = $query->limit(3)->get();
        $colorService = app(SysColorService::class);
        $isApprenant = $user->hasRole(Role::APPRENANT_ROLE);

        $columns = $isApprenant
            ? ['Projet', 'Deadline', 'État', 'Progression']
            : ['Groupe', 'Apprenant', 'Projet', 'État', 'Avancement'];

        $rows = $items->map(function (RealisationProjet $rp) use ($colorService, $isApprenant) {
            $etat = $rp->etatsRealisationProjet;
            $bgHex = $etat?->sysColor?->hex ?? '#6c757d';
            $etatCell = [
                'type' => 'badge',
                'value' => $etat?->titre ?? '—',
                'bg' => $bgHex,
                'color' => $colorService->getTextColorForBackground($bgHex),
            ];
            $progressVal = (int) ($isApprenant ? ($rp->progression_execution_cache ?? 0) : ($rp->avancement_projet ?? 0));
            $progressCell = ['type' => 'progress', 'value' => $progressVal];

            if ($isApprenant) {
                $deadline = $rp->affectationProjet?->date_fin ? Carbon::parse($rp->affectationProjet->date_fin) : null;
                $deadlineHex = $deadline && $deadline->diffInDays(now(), false) === 0 ? '#dc3545' : '#17a2b8';

                return [
                    $rp->affectationProjet?->projet?->titre ?? '—',
                    [
                        'type' => 'badge',
                        'value' => $deadline ? $deadline->diffForHumans() : '—',
                        'bg' => $deadlineHex,
                        'color' => $colorService->getTextColorForBackground($deadlineHex),
                    ],
                    $etatCell,
                    $progressCell,
                ];
            }

            return [
                $rp->affectationProjet?->groupe?->code ?? '—',
                (string) ($rp->apprenant ?? '—'),
                $rp->affectationProjet?->projet?->titre ?? '—',
                $etatCell,
                $progressCell,
            ];
        })->all();

        return [
            'count' => $totalCount,
            'columns' => $columns,
            'rows' => $rows,
            'link' => $this->safeRoute('realisationProjets.index'),
        ];
    }
}
