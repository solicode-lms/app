<?php

namespace Modules\PkgStatistiques\Services\DTO;

use Carbon\Carbon;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * Périmètre typé et immuable transmis à `StatEngine::resolve()`.
 */
class StatScope
{
    /**
     * @param  array<int, int>  $filiereIds
     * @param  array<int, int>  $groupeIds
     * @param  array<int, int>  $projetIds
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public readonly string $role = 'guest',
        public readonly ?int $userId = null,
        public readonly ?int $formateurId = null,
        public readonly ?int $apprenantId = null,
        public readonly array $filiereIds = [],
        public readonly array $groupeIds = [],
        public readonly array $projetIds = [],
        public readonly string $dateReference = '',
        public readonly bool $forceRefresh = false,
        public readonly array $extra = [],
    ) {
    }

    /**
     * Construit un `StatScope` depuis l'utilisateur courant, son scope résolu et le filtre actif.
     *
     * @param  array<string, mixed>  $resolvedScope
     * @param  array<string, mixed>  $extra
     */
    public static function fromDashboardContext(
        User $user,
        array $resolvedScope,
        ?WidgetFilterContext $context = null,
        bool $forceRefresh = false,
        array $extra = []
    ): self {
        $filters = ($context && $context->hasActiveFilter) ? $context->toScopeFilters() : [];

        $filiereIds = self::normalizeIds($filters['filiere_ids'] ?? ($context?->filiereId ? [$context->filiereId] : []));
        $groupeIds = self::normalizeIds($filters['groupe_ids'] ?? ($context?->groupeId ? [$context->groupeId] : []));
        $projetIds = self::normalizeIds($filters['projet_ids'] ?? ($context?->projetId ? [$context->projetId] : []));

        return new self(
            role: (string) ($resolvedScope['role'] ?? 'guest'),
            userId: (int) $user->id,
            formateurId: isset($resolvedScope['formateur_id']) ? (int) $resolvedScope['formateur_id'] : null,
            apprenantId: isset($resolvedScope['apprenant_id']) ? (int) $resolvedScope['apprenant_id'] : null,
            filiereIds: $filiereIds,
            groupeIds: $groupeIds,
            projetIds: $projetIds,
            dateReference: Carbon::today()->toDateString(),
            forceRefresh: $forceRefresh,
            extra: $extra,
        );
    }

    /**
     * Retourne le tableau `scopeFilters` attendu par les services existants (`groupe_ids`, `projet_ids`, `filiere_ids`).
     *
     * @return array<string, array<int, int>>
     */
    public function toScopeFilters(): array
    {
        $out = [];
        if (!empty($this->filiereIds)) {
            $out['filiere_ids'] = $this->filiereIds;
        }
        if (!empty($this->groupeIds)) {
            $out['groupe_ids'] = $this->groupeIds;
        }
        if (!empty($this->projetIds)) {
            $out['projet_ids'] = $this->projetIds;
        }

        return $out;
    }

    public function fingerprint(): string
    {
        $filieres = $this->filiereIds;
        $groupes = $this->groupeIds;
        $projets = $this->projetIds;
        sort($filieres);
        sort($groupes);
        sort($projets);

        return md5((string) json_encode([
            'role' => $this->role,
            'user_id' => $this->apprenantId !== null ? $this->userId : null,
            'formateur_id' => $this->formateurId,
            'apprenant_id' => $this->apprenantId,
            'filiere_ids' => $filieres,
            'groupe_ids' => $groupes,
            'projet_ids' => $projets,
            'date' => $this->dateReference ?: Carbon::today()->toDateString(),
            'extra' => $this->extra,
        ]));
    }

    public function withForceRefresh(bool $force = true): self
    {
        return new self(
            role: $this->role,
            userId: $this->userId,
            formateurId: $this->formateurId,
            apprenantId: $this->apprenantId,
            filiereIds: $this->filiereIds,
            groupeIds: $this->groupeIds,
            projetIds: $this->projetIds,
            dateReference: $this->dateReference,
            forceRefresh: $force,
            extra: $this->extra,
        );
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, int>
     */
    protected static function normalizeIds(array $values): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn ($v): int => (int) $v,
            $values
        ), static fn (int $id): bool => $id > 0)));
        sort($ids);

        return $ids;
    }
}
