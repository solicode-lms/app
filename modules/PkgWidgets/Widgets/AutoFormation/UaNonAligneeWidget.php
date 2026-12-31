<?php

namespace Modules\PkgWidgets\Widgets\AutoFormation;


use Modules\PkgWidgets\Widgets\AbstractWidget;
use Illuminate\Support\Facades\DB;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class UaNonAligneeWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return "Unité d'apprentissage non aligné";
    }

    public function defaultIcon(): string
    {
        return 'fas fa-puzzle-piece';
    }

    public function defaultColorHex(): string
    {
        return '#fd7e14';
    }

    public function defaultColorReference(): ?string
    {
        return 'orange';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::TABLE;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::AUTO_FORMATION;
    }

    public function defaultOrder(): int
    {
        return 9;
    }

    public function defaultRoles(): array
    {
        return [Role::COORDINATEUR_PEDAGOGIQUE_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        $query = UniteApprentissage::query()
            ->with('microCompetence')
            ->whereNotExists(function ($sub) {
                $sub->selectRaw(1)
                    ->from('alignement_uas')
                    ->whereColumn('alignement_uas.unite_apprentissage_id', 'unite_apprentissages.id');
            });

        if ($user->hasRole(Role::FORMATEUR_ROLE) && !$user->hasRole(Role::RESPONSABLE_FORMATION_ROLE)) {
            $formateurId = $user->formateur?->id ?? -1;
            $query->whereExists(function ($sub) use ($formateurId) {
                $sub->selectRaw(1)
                    ->from('formateur_groupe')
                    ->join('groupes', 'groupes.id', '=', 'formateur_groupe.groupe_id')
                    ->join('filieres', 'filieres.id', '=', 'groupes.filiere_id')
                    ->join('modules', 'modules.filiere_id', '=', 'filieres.id')
                    ->join('competences', 'competences.module_id', '=', 'modules.id')
                    ->join('micro_competences', 'micro_competences.competence_id', '=', 'competences.id')
                    ->whereColumn('micro_competences.id', 'unite_apprentissages.micro_competence_id')
                    ->where('formateur_groupe.formateur_id', $formateurId);
            });
        }

        $ctx = $this->activeFilterContext();
        if ($ctx) {
            $targetFiliereIds = [];
            if ($ctx->filiereId !== null) {
                $targetFiliereIds = [$ctx->filiereId];
            } elseif (!empty($ctx->resolvedGroupeIds)) {
                $targetFiliereIds = Groupe::query()
                    ->whereIn('id', $ctx->resolvedGroupeIds)
                    ->whereNotNull('filiere_id')
                    ->pluck('filiere_id')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->all();
            }

            if ($ctx->projetId !== null && !empty($ctx->resolvedProjetIds)) {
                $projetFiliereIds = Projet::query()
                    ->whereIn('id', $ctx->resolvedProjetIds)
                    ->whereNotNull('filiere_id')
                    ->pluck('filiere_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $affGroupFilieres = Groupe::query()
                    ->whereHas('affectationProjets', fn ($q) => $q->whereIn('projet_id', $ctx->resolvedProjetIds))
                    ->whereNotNull('filiere_id')
                    ->pluck('filiere_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $fromProjet = array_values(array_unique(array_merge($projetFiliereIds, $affGroupFilieres)));
                $targetFiliereIds = empty($targetFiliereIds)
                    ? $fromProjet
                    : array_values(array_intersect($targetFiliereIds, $fromProjet));
            }

            $targetFiliereIds = !empty($targetFiliereIds) ? $targetFiliereIds : [-1];
            $query->whereHas('microCompetence.competence.module', function ($q) use ($targetFiliereIds) {
                $q->whereIn('filiere_id', $targetFiliereIds);
            });
        }

        $totalCount = (clone $query)->count();
        $rows = $query->orderBy('code')->limit(5)->get()->map(static fn (UniteApprentissage $ua) => [
            (string) ($ua->code ?? '—'),
            (string) ($ua->nom ?? '—'),
            (string) ($ua->microCompetence?->titre ?? '—'),
        ])->all();

        return [
            'count' => $totalCount,
            'columns' => ['Code', 'Nom', 'Autoformation'],
            'rows' => $rows,
            'link' => $this->safeRoute('uniteApprentissages.index'),
        ];
    }
}
