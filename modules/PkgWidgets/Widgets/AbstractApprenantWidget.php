<?php

namespace Modules\PkgWidgets\Widgets;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;

/**
 * Socle partagé par les widgets de suivi Apprenants (réutilise ApprenantService sans SessionState).
 */
abstract class AbstractApprenantWidget extends AbstractWidget
{
    /**
     * Exécute un callable dans le contexte temporaire d'authentification de `$user`
     * si `$user` diffère de l'utilisateur courant, afin de réutiliser `ApprenantServiceWidgets`.
     */
    protected function withUserContext(User $user, callable $callback): mixed
    {
        $previous = Auth::user();
        if (!$previous || (int) $previous->getKey() !== (int) $user->getKey()) {
            Auth::setUser($user);
        }

        try {
            return $callback(app(ApprenantService::class));
        } finally {
            if ($previous && (int) $previous->getKey() !== (int) $user->getKey()) {
                Auth::setUser($previous);
            }
        }
    }

    protected function scopedApprenantsCount(User $user, string $workflowCode, bool $hasWorkflow): int
    {
        $relation = 'realisationProjets.realisationTaches.etatRealisationTache.workflowTache';
        $callback = static fn (Builder $q) => $q->where('code', $workflowCode);

        $query = $hasWorkflow
            ? Apprenant::whereHas($relation, $callback)
            : Apprenant::whereDoesntHave($relation, $callback);

        if ($user->hasRole(Role::APPRENANT_ROLE)) {
            $apprenantId = $user->apprenant?->id ?? -1;
            $query->whereHas('groupes.apprenants', fn (Builder $q) => $q->where('id', $apprenantId));
        } elseif ($user->hasRole(Role::FORMATEUR_ROLE) && !$user->hasRole(Role::RESPONSABLE_FORMATION_ROLE)) {
            $formateurId = $user->formateur?->id ?? -1;
            $query->whereHas('groupes.formateurs', fn (Builder $q) => $q->where('id', $formateurId));
        }

        $scope = $this->activeFilterContext()?->toScopeFilters() ?? [];
        if (!empty($scope['groupe_ids'])) {
            $query->whereHas('groupes', fn (Builder $q) => $q->whereIn('groupes.id', $scope['groupe_ids']));
        }
        if (!empty($scope['projet_ids'])) {
            $query->whereHas('realisationProjets.affectationProjet', fn (Builder $q) => $q->whereIn('projet_id', $scope['projet_ids']));
        }

        return $query->count();
    }

    /**
     * @return array{count: int, columns: array<int, string>, rows: array<int, array<int, mixed>>, link: ?string}
     */
    protected function buildApprenantTablePayload(
        User $user,
        string $serviceMethod,
        string $thirdKey,
        string $thirdLabel,
        int $limit = 5
    ): array {
        $scope = $this->activeFilterContext()?->toScopeFilters() ?? [];
        /** @var array<int, array<string, mixed>> $all */
        $all = $this->withUserContext($user, static fn (ApprenantService $service) => $service->{$serviceMethod}($scope));
        $isAdmin = $user->hasRole(Role::RESPONSABLE_FORMATION_ROLE);

        $columns = $isAdmin
            ? ['Apprenant', 'Groupe', $thirdLabel]
            : ['Apprenant', $thirdLabel];

        $rows = [];
        foreach (array_slice($all, 0, $limit) as $entry) {
            $apprenantLabel = (string) ($entry['apprenant'] ?? '—');
            $thirdValue = (string) ($entry[$thirdKey] ?? '—');
            $rows[] = $isAdmin
                ? [$apprenantLabel, (string) ($entry['groupe'] ?? '—'), $thirdValue]
                : [$apprenantLabel, $thirdValue];
        }

        return [
            'count' => count($all),
            'columns' => $columns,
            'rows' => $rows,
            'link' => $this->safeRoute('apprenants.index'),
        ];
    }
}
