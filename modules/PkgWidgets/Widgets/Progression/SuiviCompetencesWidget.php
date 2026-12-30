<?php

namespace Modules\PkgWidgets\Widgets\Progression;


use Modules\PkgWidgets\Widgets\AbstractWidget;
use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class SuiviCompetencesWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Suivi des compétences';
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
        return WidgetSectionEnum::PROGRESSION;
    }

    public function defaultOrder(): int
    {
        return 57;
    }

    public function defaultRoles(): array
    {
        return [Role::APPRENANT_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        $query = RealisationCompetence::query()
            ->with(['apprenant', 'competence', 'etatRealisationCompetence.sysColor'])
            ->leftJoin('etat_realisation_competences as erc', 'realisation_competences.etat_realisation_competence_id', '=', 'erc.id')
            ->select('realisation_competences.*')
            ->orderByDesc('erc.ordre');

        if ($user->hasRole(Role::APPRENANT_ROLE)) {
            $query->where('realisation_competences.apprenant_id', $user->apprenant?->id ?? -1);
        } elseif ($user->hasRole(Role::FORMATEUR_ROLE) && !$user->hasRole(Role::RESPONSABLE_FORMATION_ROLE)) {
            $formateurId = $user->formateur?->id ?? -1;
            $query->whereHas('apprenant.groupes.formateurs', fn (Builder $q) => $q->where('id', $formateurId));
        }

        $scope = $this->activeFilterContext()?->toScopeFilters() ?? [];
        if (!empty($scope['groupe_ids'])) {
            $query->whereHas('apprenant.groupes', fn (Builder $q) => $q->whereIn('groupes.id', $scope['groupe_ids']));
        }
        if (!empty($scope['projet_ids'])) {
            $query->whereHas('apprenant.realisationProjets.affectationProjet', fn (Builder $q) => $q->whereIn('projet_id', $scope['projet_ids']));
        }

        $totalCount = (clone $query)->toBase()->getCountForPagination();
        $items = $query->limit(10)->get();
        $colorService = app(SysColorService::class);
        $isApprenant = $user->hasRole(Role::APPRENANT_ROLE);

        $columns = $isApprenant
            ? ['Compétence', 'Progression', 'Note', 'État']
            : ['Apprenant', 'Compétence', 'Progression', 'Note', 'État'];

        $rows = $items->map(function (RealisationCompetence $rc) use ($colorService, $isApprenant) {
            $bgHex = $rc->etatRealisationCompetence?->sysColor?->hex ?? '#6c757d';
            $etatCell = [
                'type' => 'badge',
                'value' => $rc->etatRealisationCompetence?->nom ?? '—',
                'bg' => $bgHex,
                'color' => $colorService->getTextColorForBackground($bgHex),
            ];
            $progressCell = ['type' => 'progress', 'value' => (int) ($rc->progression_cache ?? 0)];
            $noteCell = (string) ($rc->note_sur_bareme ?? $rc->note_cache ?? '—');

            return $isApprenant
                ? [$rc->competence?->nom ?? '—', $progressCell, $noteCell, $etatCell]
                : [(string) ($rc->apprenant ?? '—'), $rc->competence?->nom ?? '—', $progressCell, $noteCell, $etatCell];
        })->all();

        return [
            'count' => $totalCount,
            'columns' => $columns,
            'rows' => $rows,
            'link' => $this->safeRoute('realisationCompetences.index'),
        ];
    }
}
