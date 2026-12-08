<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;

/**
 * Contexte de filtrage du tableau de bord (`Cohorte = Groupe`, `Session = Projet`, `Filiere`) selon le rôle.
 */
class WidgetFilterContext
{
    /**
     * @param array<int, int> $resolvedGroupeIds
     * @param array<int, int> $resolvedProjetIds
     */
    public function __construct(
        public readonly ?int $filiereId = null,
        public readonly ?int $groupeId = null,
        public readonly ?int $projetId = null,
        public readonly array $resolvedGroupeIds = [],
        public readonly array $resolvedProjetIds = [],
        public readonly bool $isAnonymized = false,
        public readonly string $roleScope = 'apprenant',
        public readonly bool $hasActiveFilter = false,
    ) {
    }

    /**
     * Construit le contexte filtré et sécurisé selon le rôle de `$user`.
     *
     * @param array<string, mixed> $filters
     */
    public static function fromRequest(User $user, array $filters = []): self
    {
        $rawFiliere = !empty($filters['filiere_id']) ? (int) $filters['filiere_id'] : null;
        $rawGroupe = !empty($filters['groupe_id']) ? (int) $filters['groupe_id'] : null;
        $rawProjet = !empty($filters['projet_id']) ? (int) $filters['projet_id'] : null;
        $hasActiveFilter = $rawFiliere !== null || $rawGroupe !== null || $rawProjet !== null;

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root', 'responsable', Role::SURVEILLANT_GENERAL_ROLE]);
        $isChercheur = $user->hasRole(Role::CHERCHEUR_ROLE);
        $isGlobal = $isAdmin || $isChercheur;
        $isFormateur = !$isGlobal && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);
        $isAnonymized = $isChercheur && !$isAdmin;

        if ($isGlobal) {
            return self::resolveGlobal($rawFiliere, $rawGroupe, $rawProjet, $isAnonymized, $hasActiveFilter);
        }

        if ($isFormateur) {
            return self::resolveFormateur($user, $rawFiliere, $rawGroupe, $rawProjet, $hasActiveFilter);
        }

        return self::resolveApprenant($user, $rawProjet, $hasActiveFilter);
    }

    private static function resolveGlobal(?int $filiereId, ?int $groupeId, ?int $projetId, bool $isAnonymized, bool $hasActiveFilter = false): self
    {
        $resolvedGroupeIds = [];
        $resolvedProjetIds = [];

        if ($groupeId !== null) {
            $resolvedGroupeIds = [$groupeId];
        } elseif ($filiereId !== null) {
            $ids = Groupe::query()->where('filiere_id', $filiereId)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $resolvedGroupeIds = !empty($ids) ? $ids : [-1];
        }

        if ($projetId !== null) {
            $resolvedProjetIds = [$projetId];
        } elseif ($filiereId !== null && $groupeId === null) {
            $ids = Projet::query()
                ->where(function ($q) use ($filiereId) {
                    $q->where('filiere_id', $filiereId)
                        ->orWhereHas('affectationProjets.groupe', fn ($sub) => $sub->where('filiere_id', $filiereId));
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $resolvedProjetIds = !empty($ids) ? $ids : [-1];
        }

        return new self(
            filiereId: $filiereId,
            groupeId: $groupeId,
            projetId: $projetId,
            resolvedGroupeIds: $resolvedGroupeIds,
            resolvedProjetIds: $resolvedProjetIds,
            isAnonymized: $isAnonymized,
            roleScope: 'global',
            hasActiveFilter: $hasActiveFilter,
        );
    }

    private static function resolveFormateur(User $user, ?int $filiereId, ?int $groupeId, ?int $projetId, bool $hasActiveFilter = false): self
    {
        $formateurId = $user->formateur?->id;
        if (!$formateurId) {
            return new self(null, null, null, [-1], [-1], false, 'formateur', $hasActiveFilter);
        }

        $allowedGroupeIds = Groupe::query()
            ->whereHas('formateurs', fn ($q) => $q->where('formateurs.id', $formateurId))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $allowedFiliereIds = Groupe::query()
            ->whereIn('id', !empty($allowedGroupeIds) ? $allowedGroupeIds : [-1])
            ->whereNotNull('filiere_id')
            ->pluck('filiere_id')
            ->merge(
                Projet::query()->where('formateur_id', $formateurId)->whereNotNull('filiere_id')->pluck('filiere_id')
            )
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $allowedProjetIds = Projet::query()
            ->where(function ($q) use ($formateurId, $allowedGroupeIds) {
                $q->where('formateur_id', $formateurId);
                if (!empty($allowedGroupeIds)) {
                    $q->orWhereHas('affectationProjets', fn ($sub) => $sub->whereIn('groupe_id', $allowedGroupeIds));
                }
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $effectiveFiliereId = $filiereId !== null && in_array($filiereId, $allowedFiliereIds, true) ? $filiereId : null;
        $effectiveGroupeId = $groupeId !== null && in_array($groupeId, $allowedGroupeIds, true) ? $groupeId : null;
        $effectiveProjetId = $projetId !== null && in_array($projetId, $allowedProjetIds, true) ? $projetId : null;

        if ($effectiveGroupeId !== null) {
            $resolvedGroupeIds = [$effectiveGroupeId];
        } elseif ($effectiveFiliereId !== null) {
            $filteredGroupes = Groupe::query()
                ->whereIn('id', !empty($allowedGroupeIds) ? $allowedGroupeIds : [-1])
                ->where('filiere_id', $effectiveFiliereId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $resolvedGroupeIds = !empty($filteredGroupes) ? $filteredGroupes : [-1];
        } elseif ($groupeId !== null || $filiereId !== null) {
            $resolvedGroupeIds = [-1];
        } else {
            $resolvedGroupeIds = $allowedGroupeIds;
        }

        if ($effectiveProjetId !== null) {
            $resolvedProjetIds = [$effectiveProjetId];
        } elseif ($projetId !== null) {
            $resolvedProjetIds = [-1];
        } elseif ($effectiveFiliereId !== null) {
            $filteredProjets = Projet::query()
                ->whereIn('id', !empty($allowedProjetIds) ? $allowedProjetIds : [-1])
                ->where(function ($q) use ($effectiveFiliereId) {
                    $q->where('filiere_id', $effectiveFiliereId)
                        ->orWhereHas('affectationProjets.groupe', fn ($sub) => $sub->where('filiere_id', $effectiveFiliereId));
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $resolvedProjetIds = !empty($filteredProjets) ? $filteredProjets : [-1];
        } else {
            $resolvedProjetIds = $allowedProjetIds;
        }

        return new self(
            filiereId: $effectiveFiliereId,
            groupeId: $effectiveGroupeId,
            projetId: $effectiveProjetId,
            resolvedGroupeIds: !empty($resolvedGroupeIds) ? $resolvedGroupeIds : [-1],
            resolvedProjetIds: !empty($resolvedProjetIds) ? $resolvedProjetIds : [-1],
            isAnonymized: false,
            roleScope: 'formateur',
            hasActiveFilter: $hasActiveFilter,
        );
    }

    private static function resolveApprenant(User $user, ?int $projetId, bool $hasActiveFilter = false): self
    {
        $apprenantId = $user->apprenant?->id;
        if (!$apprenantId) {
            return new self(null, null, null, [], [-1], false, 'apprenant', $hasActiveFilter);
        }

        $allowedProjetIds = AffectationProjet::query()
            ->whereHas('realisationProjets', fn ($q) => $q->where('apprenant_id', $apprenantId))
            ->pluck('projet_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $effectiveProjetId = $projetId !== null && in_array($projetId, $allowedProjetIds, true) ? $projetId : null;
        $resolvedProjetIds = $effectiveProjetId !== null
            ? [$effectiveProjetId]
            : ($projetId !== null ? [-1] : $allowedProjetIds);

        return new self(
            filiereId: null,
            groupeId: null,
            projetId: $effectiveProjetId,
            resolvedGroupeIds: [],
            resolvedProjetIds: !empty($resolvedProjetIds) ? $resolvedProjetIds : [-1],
            isAnonymized: false,
            roleScope: 'apprenant',
            hasActiveFilter: $hasActiveFilter,
        );
    }

    /**
     * Retourne les options disponibles pour le bandeau de filtres contextuels selon le rôle.
     *
     * @return array<string, mixed>
     */
    public static function optionsForUser(User $user, ?int $filiereId = null, ?int $groupeId = null): array
    {
        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root', 'responsable', Role::SURVEILLANT_GENERAL_ROLE]);
        $isChercheur = $user->hasRole(Role::CHERCHEUR_ROLE);
        $isGlobal = $isAdmin || $isChercheur;
        $isFormateur = !$isGlobal && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);

        if ($isGlobal) {
            $filieres = Filiere::query()->orderBy('nom')->get(['id', 'code', 'nom'])
                ->map(fn (Filiere $f) => ['id' => (string) $f->id, 'label' => trim(($f->code ? $f->code . ' — ' : '') . $f->nom)])
                ->values()->all();

            $groupesQuery = Groupe::query()->orderBy('code');
            if ($filiereId) {
                $groupesQuery->where('filiere_id', $filiereId);
            }
            $groupes = $groupesQuery->get(['id', 'code', 'nom'])
                ->map(fn (Groupe $g) => ['id' => (string) $g->id, 'label' => $g->code ?: $g->nom])
                ->values()->all();

            $projetsQuery = Projet::query()->whereHas('affectationProjets')->orderBy('titre');
            if ($filiereId) {
                $projetsQuery->where(function ($q) use ($filiereId) {
                    $q->where('filiere_id', $filiereId)
                        ->orWhereHas('affectationProjets.groupe', fn ($sub) => $sub->where('filiere_id', $filiereId));
                });
            }
            if ($groupeId) {
                $projetsQuery->whereHas('affectationProjets', fn ($q) => $q->where('groupe_id', $groupeId));
            }
            $projets = $projetsQuery->get(['id', 'titre'])
                ->map(fn (Projet $p) => ['id' => (string) $p->id, 'label' => $p->titre])
                ->values()->all();

            return [
                'enabled' => true,
                'roleScope' => 'global',
                'canFilterFiliere' => true,
                'canFilterGroupe' => true,
                'canFilterProjet' => true,
                'isAnonymized' => $isChercheur && !$isAdmin,
                'filieres' => $filieres,
                'groupes' => $groupes,
                'projets' => $projets,
            ];
        }

        if ($isFormateur) {
            $formateurId = $user->formateur?->id;
            $allGroupes = $formateurId
                ? Groupe::query()
                    ->whereHas('formateurs', fn ($q) => $q->where('formateurs.id', $formateurId))
                    ->orderBy('code')
                    ->get(['id', 'code', 'nom', 'filiere_id'])
                : collect();

            $allowedGroupeIds = $allGroupes->pluck('id')->map(fn ($id) => (int) $id)->all();
            $allowedFiliereIds = $allGroupes->pluck('filiere_id')->filter()
                ->merge(
                    $formateurId
                        ? Projet::query()->where('formateur_id', $formateurId)->whereNotNull('filiere_id')->pluck('filiere_id')
                        : collect()
                )
                ->unique()->values()->all();

            $filieres = !empty($allowedFiliereIds)
                ? Filiere::query()->whereIn('id', $allowedFiliereIds)->orderBy('nom')->get(['id', 'code', 'nom'])
                    ->map(fn (Filiere $f) => ['id' => (string) $f->id, 'label' => trim(($f->code ? $f->code . ' — ' : '') . $f->nom)])
                    ->values()->all()
                : [];

            $filteredGroupes = ($filiereId ? $allGroupes->where('filiere_id', $filiereId) : $allGroupes)
                ->map(fn (Groupe $g) => ['id' => (string) $g->id, 'label' => $g->code ?: $g->nom])
                ->values()->all();

            $projetsQuery = Projet::query()->orderBy('titre');
            if ($formateurId) {
                $projetsQuery->where(function ($q) use ($formateurId, $allowedGroupeIds) {
                    $q->where('formateur_id', $formateurId);
                    if (!empty($allowedGroupeIds)) {
                        $q->orWhereHas('affectationProjets', fn ($sub) => $sub->whereIn('groupe_id', $allowedGroupeIds));
                    }
                });
            } else {
                $projetsQuery->whereRaw('1 = 0');
            }
            if ($filiereId) {
                $projetsQuery->where(function ($q) use ($filiereId) {
                    $q->where('filiere_id', $filiereId)
                        ->orWhereHas('affectationProjets.groupe', fn ($sub) => $sub->where('filiere_id', $filiereId));
                });
            }
            if ($groupeId && in_array($groupeId, $allowedGroupeIds, true)) {
                $projetsQuery->whereHas('affectationProjets', fn ($q) => $q->where('groupe_id', $groupeId));
            }
            $projets = $projetsQuery->get(['id', 'titre'])
                ->map(fn (Projet $p) => ['id' => (string) $p->id, 'label' => $p->titre])
                ->values()->all();

            return [
                'enabled' => true,
                'roleScope' => 'formateur',
                'canFilterFiliere' => true,
                'canFilterGroupe' => $allGroupes->count() > 1,
                'canFilterProjet' => true,
                'isAnonymized' => false,
                'filieres' => $filieres,
                'groupes' => $filteredGroupes,
                'projets' => $projets,
            ];
        }

        $apprenantId = $user->apprenant?->id;
        $projets = $apprenantId
            ? Projet::query()
                ->whereHas('affectationProjets.realisationProjets', fn ($q) => $q->where('apprenant_id', $apprenantId))
                ->orderBy('titre')
                ->get(['id', 'titre'])
                ->map(fn (Projet $p) => ['id' => (string) $p->id, 'label' => $p->titre])
                ->values()->all()
            : [];

        return [
            'enabled' => true,
            'roleScope' => 'apprenant',
            'canFilterFiliere' => false,
            'canFilterGroupe' => false,
            'canFilterProjet' => true,
            'isAnonymized' => false,
            'filieres' => [],
            'groupes' => [],
            'projets' => $projets,
        ];
    }

    /**
     * Paramètres de requête transmis aux pages de détail `PkgTableauBord`.
     *
     * @return array<string, mixed>
     */
    public function toQueryParams(?string $from = null): array
    {
        $params = array_filter([
            'filiere_id' => $this->filiereId,
            'groupe_id' => $this->groupeId,
            'projet_id' => $this->projetId,
            'from' => $from,
        ], static fn ($value) => $value !== null && $value !== '');

        return $params;
    }

    public function hasExplicitSelection(): bool
    {
        return $this->filiereId !== null || $this->groupeId !== null || $this->projetId !== null;
    }

    /**
     * Retourne les IDs de groupes pertinents pour les widgets planning (`seances` / `presences`).
     * Si seul `projet_id` est sélectionné, déduit les groupes via `affectation_projets`.
     *
     * @return array<int, int>
     */
    public function resolveGroupeIdsIncludingProjet(): array
    {
        if (!$this->hasActiveFilter) {
            return [];
        }

        $groupeIds = $this->resolvedGroupeIds;
        if ($this->projetId !== null && !empty($this->resolvedProjetIds)) {
            $projetGroupes = AffectationProjet::query()
                ->whereIn('projet_id', $this->resolvedProjetIds)
                ->pluck('groupe_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $groupeIds = empty($groupeIds)
                ? $projetGroupes
                : array_values(array_intersect($groupeIds, $projetGroupes));

            if (empty($groupeIds)) {
                $groupeIds = [-1];
            }
        }

        return $groupeIds;
    }

    /**
     * Filtre normalisé transmis aux services opérationnels W-01..W-06 et widgets existants.
     *
     * @return array{groupe_ids?: array<int, int>, projet_ids?: array<int, int>}
     */
    public function toScopeFilters(): array
    {
        if (!$this->hasActiveFilter) {
            return [];
        }

        $filters = [];
        if (!empty($this->resolvedGroupeIds)) {
            $filters['groupe_ids'] = $this->resolvedGroupeIds;
        }
        if (!empty($this->resolvedProjetIds)) {
            $filters['projet_ids'] = $this->resolvedProjetIds;
        }

        return $filters;
    }
}
