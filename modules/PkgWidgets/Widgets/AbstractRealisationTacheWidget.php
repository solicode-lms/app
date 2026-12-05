<?php

namespace Modules\PkgWidgets\Widgets;

use Illuminate\Database\Eloquent\Builder;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Models\RealisationTache;

/**
 * Socle partagé par les widgets basés sur `RealisationTache` (évite la duplication de scoping).
 */
abstract class AbstractRealisationTacheWidget extends AbstractWidget
{
    /**
     * @param string|array<int, string> $workflowCodes
     */
    protected function baseScopedQuery(User $user, string|array $workflowCodes): Builder
    {
        $codes = (array) $workflowCodes;
        $query = RealisationTache::query()
            ->whereHas('etatRealisationTache.workflowTache', fn (Builder $q) => $q->whereIn('code', $codes));

        if ($user->hasRole(Role::APPRENANT_ROLE)) {
            $apprenantId = $user->apprenant?->id;
            $query->whereHas('realisationProjet', fn (Builder $q) => $q->where('apprenant_id', $apprenantId ?? -1));
        } elseif ($user->hasRole(Role::FORMATEUR_ROLE) && !$user->hasRole(Role::ADMIN_ROLE)) {
            $formateurId = $user->formateur?->id;
            $query->whereHas('realisationProjet.affectationProjet.projet', fn (Builder $q) => $q->where('formateur_id', $formateurId ?? -1));
        }

        return $query;
    }

    /**
     * @return array{count: int, total: int, link: ?string}
     */
    protected function buildCountRatioPayload(User $user, string $countCode, string $totalCode): array
    {
        $count = $this->baseScopedQuery($user, $countCode)->count();
        $total = $this->baseScopedQuery($user, $totalCode)->count();

        return [
            'count' => $count,
            'total' => $total,
            'link' => $this->safeRoute('realisationTaches.index'),
        ];
    }
}
