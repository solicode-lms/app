<?php

namespace Modules\PkgWidgets\Widgets;

use Illuminate\Support\Facades\Schema;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\UserPackageParametreService;
use Modules\PkgApprenants\Models\Apprenant;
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
     * Indique si le mode anonymisé est actif pour l'utilisateur courant (`chercheur`).
     */
    public static function isAnonymizedForUser(User $user): bool
    {
        $activeRoleService = app(ActiveRoleService::class);
        $isAdmin = $activeRoleService->hasActiveUiRole($user, [Role::RESPONSABLE_FORMATION_ROLE, 'root', Role::SURVEILLANT_GENERAL_ROLE]);
        $isChercheur = $activeRoleService->hasActiveUiRole($user, Role::CHERCHEUR_ROLE);

        if (!$isChercheur || $isAdmin) {
            return false;
        }

        if (Schema::hasTable('user_package_parametres')) {
            $pref = app(UserPackageParametreService::class)->getParametre($user->id, 'PkgWidgets', 'anonymized_mode', true);

            return filter_var($pref, FILTER_VALIDATE_BOOLEAN);
        }

        return true;
    }

    /**
     * Indique si l'utilisateur peut activer ou désactiver le mode anonymisé.
     */
    public static function canToggleAnonymizationForUser(User $user): bool
    {
        $activeRoleService = app(ActiveRoleService::class);
        $isAdmin = $activeRoleService->hasActiveUiRole($user, [Role::RESPONSABLE_FORMATION_ROLE, 'root', Role::SURVEILLANT_GENERAL_ROLE]);

        return $activeRoleService->hasActiveUiRole($user, Role::CHERCHEUR_ROLE) && !$isAdmin;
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

        $activeRoleService = app(ActiveRoleService::class);
        $isAdmin = $activeRoleService->hasActiveUiRole($user, [Role::RESPONSABLE_FORMATION_ROLE, 'root', Role::SURVEILLANT_GENERAL_ROLE]);
        $isChercheur = $activeRoleService->hasActiveUiRole($user, Role::CHERCHEUR_ROLE);
        $isGlobal = $isAdmin || $isChercheur;
        $isFormateur = !$isGlobal && $activeRoleService->hasActiveUiRole($user, [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);
        $isAnonymized = self::isAnonymizedForUser($user);

        if ($isGlobal) {
            return self::resolveGlobal($rawFiliere, $rawGroupe, $rawProjet, $isAnonymized, $hasActiveFilter);
        }

        if ($isFormateur) {
            return self::resolveFormateur($user, $rawFiliere, $rawGroupe, $rawProjet, $hasActiveFilter);
        }

        return self::resolveApprenant($user, $rawProjet, $rawProjet !== null);
    }

    /**
     * Vérifie si `$viewer` est autorisé à prévisualiser le tableau de bord d'un apprenant donné.
     */
    public static function resolvePreviewApprenantUser(User $viewer, ?int $apprenantId): ?Apprenant
    {
        if (!$apprenantId || $apprenantId <= 0) {
            return null;
        }

        $activeRoleService = app(ActiveRoleService::class);
        $isAdmin = $activeRoleService->hasActiveUiRole($viewer, [Role::RESPONSABLE_FORMATION_ROLE, 'root', Role::SURVEILLANT_GENERAL_ROLE]);
        $isChercheur = $activeRoleService->hasActiveUiRole($viewer, Role::CHERCHEUR_ROLE);
        if ($isChercheur && !$isAdmin) {
            return null;
        }

        $isFormateur = !$isAdmin && $activeRoleService->hasActiveUiRole($viewer, [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);
        if (!$isAdmin && !$isFormateur) {
            return null;
        }

        $query = Apprenant::query()
            ->with(['user', 'groupes'])
            ->whereKey($apprenantId)
            ->where('actif', true)
            ->whereNotNull('user_id');

        if ($isFormateur) {
            $formateurId = $viewer->formateur?->id;
            if (!$formateurId) {
                return null;
            }
            $query->whereHas('groupes.formateurs', fn ($q) => $q->where('formateurs.id', $formateurId));
        }

        /** @var Apprenant|null $apprenant */
        $apprenant = $query->first();
        if (!$apprenant || !$apprenant->user instanceof User) {
            return null;
        }

        return $apprenant;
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
            ->where('formateur_id', $formateurId)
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
    public static function optionsForUser(User $user, ?int $filiereId = null, ?int $groupeId = null, ?int $apprenantId = null): array
    {
        $activeRoleService = app(ActiveRoleService::class);
        $isAdmin = $activeRoleService->hasActiveUiRole($user, [Role::RESPONSABLE_FORMATION_ROLE, 'root', Role::SURVEILLANT_GENERAL_ROLE]);
        $isChercheur = $activeRoleService->hasActiveUiRole($user, Role::CHERCHEUR_ROLE);
        $isGlobal = $isAdmin || $isChercheur;
        $isFormateur = !$isGlobal && $activeRoleService->hasActiveUiRole($user, [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);

        if ($isGlobal) {
            $isAnonymized = self::isAnonymizedForUser($user);
            $canToggleAnonymization = self::canToggleAnonymizationForUser($user);
            $canFilterApprenant = !$isChercheur || $isAdmin;
            $previewApprenant = ($canFilterApprenant && $apprenantId)
                ? self::resolvePreviewApprenantUser($user, $apprenantId)
                : null;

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

            $apprenants = [];
            if ($canFilterApprenant) {
                $apprenantsQuery = Apprenant::query()
                    ->where('actif', true)
                    ->whereNotNull('user_id')
                    ->with(['groupes:id,code,nom,filiere_id'])
                    ->orderBy('nom')
                    ->orderBy('prenom');

                if ($filiereId) {
                    $apprenantsQuery->whereHas('groupes', fn ($q) => $q->where('filiere_id', $filiereId));
                }
                if ($groupeId) {
                    $apprenantsQuery->whereHas('groupes', fn ($q) => $q->where('groupes.id', $groupeId));
                }

                $apprenants = $apprenantsQuery->get(['id', 'nom', 'prenom', 'user_id'])
                    ->map(fn (Apprenant $a) => self::formatApprenantOption($a, $filiereId, $groupeId))
                    ->values()->all();
            }

            $projetsQuery = Projet::query()->whereHas('affectationProjets')->orderByRaw('CASE WHEN ordre IS NULL THEN 1 ELSE 0 END ASC, ordre ASC')->orderBy('titre');
            if ($filiereId) {
                $projetsQuery->where(function ($q) use ($filiereId) {
                    $q->where('filiere_id', $filiereId)
                        ->orWhereHas('affectationProjets.groupe', fn ($sub) => $sub->where('filiere_id', $filiereId));
                });
            }
            if ($groupeId) {
                $projetsQuery->whereHas('affectationProjets', fn ($q) => $q->where('groupe_id', $groupeId));
            }
            if ($previewApprenant) {
                $projetsQuery->whereHas('affectationProjets.realisationProjets', fn ($q) => $q->where('apprenant_id', $previewApprenant->id));
            }
            $projets = $projetsQuery->get(['id', 'titre'])
                ->map(fn (Projet $p) => ['id' => (string) $p->id, 'label' => $p->titre])
                ->values()->all();

            return [
                'enabled' => true,
                'roleScope' => 'global',
                'canFilterFiliere' => true,
                'canFilterGroupe' => true,
                'canFilterApprenant' => $canFilterApprenant,
                'canFilterProjet' => true,
                'canToggleAnonymization' => $canToggleAnonymization,
                'isAnonymized' => $isAnonymized,
                'filieres' => $filieres,
                'groupes' => $groupes,
                'apprenants' => $apprenants,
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

            $apprenants = [];
            if (!empty($allowedGroupeIds)) {
                $apprenantsQuery = Apprenant::query()
                    ->where('actif', true)
                    ->whereNotNull('user_id')
                    ->whereHas('groupes', fn ($q) => $q->whereIn('groupes.id', $allowedGroupeIds))
                    ->with(['groupes' => fn ($q) => $q->whereIn('groupes.id', $allowedGroupeIds)->select('groupes.id', 'code', 'nom', 'filiere_id')])
                    ->orderBy('nom')
                    ->orderBy('prenom');

                if ($filiereId) {
                    $apprenantsQuery->whereHas('groupes', fn ($q) => $q->whereIn('groupes.id', $allowedGroupeIds)->where('filiere_id', $filiereId));
                }
                if ($groupeId && in_array($groupeId, $allowedGroupeIds, true)) {
                    $apprenantsQuery->whereHas('groupes', fn ($q) => $q->where('groupes.id', $groupeId));
                }

                $apprenants = $apprenantsQuery->get(['id', 'nom', 'prenom', 'user_id'])
                    ->map(fn (Apprenant $a) => self::formatApprenantOption($a, $filiereId, $groupeId))
                    ->values()->all();
            }

            $previewApprenant = $apprenantId ? self::resolvePreviewApprenantUser($user, $apprenantId) : null;

            $projetsQuery = Projet::query()->orderByRaw('CASE WHEN ordre IS NULL THEN 1 ELSE 0 END ASC, ordre ASC')->orderBy('titre');
            if ($formateurId) {
                $projetsQuery->where('formateur_id', $formateurId);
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
            if ($previewApprenant) {
                $projetsQuery->whereHas('affectationProjets.realisationProjets', fn ($q) => $q->where('apprenant_id', $previewApprenant->id));
            }
            $projets = $projetsQuery->get(['id', 'titre'])
                ->map(fn (Projet $p) => ['id' => (string) $p->id, 'label' => $p->titre])
                ->values()->all();

            $hasMultipleGroupes = $allGroupes->count() > 1;

            return [
                'enabled' => true,
                'roleScope' => 'formateur',
                'canFilterFiliere' => $hasMultipleGroupes && count($filieres) > 1,
                'canFilterGroupe' => $hasMultipleGroupes,
                'canFilterApprenant' => true,
                'canFilterProjet' => true,
                'canToggleAnonymization' => false,
                'isAnonymized' => false,
                'filieres' => $filieres,
                'groupes' => $filteredGroupes,
                'apprenants' => $apprenants,
                'projets' => $projets,
            ];
        }

        $apprenantId = $user->apprenant?->id;
        $projets = $apprenantId
            ? Projet::query()
                ->whereHas('affectationProjets.realisationProjets', fn ($q) => $q->where('apprenant_id', $apprenantId))
                ->orderByRaw('CASE WHEN ordre IS NULL THEN 1 ELSE 0 END ASC, ordre ASC')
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
            'canFilterApprenant' => false,
            'canFilterProjet' => true,
            'canToggleAnonymization' => false,
            'isAnonymized' => false,
            'filieres' => [],
            'groupes' => [],
            'apprenants' => [],
            'projets' => $projets,
        ];
    }

    /**
     * @return array{id: string, label: string}
     */
    private static function formatApprenantOption(Apprenant $apprenant, ?int $filiereId = null, ?int $groupeId = null): array
    {
        $groupes = $apprenant->groupes;
        $codes = $groupes
            ->when($groupeId, fn ($c) => $c->where('id', $groupeId))
            ->when(!$groupeId && $filiereId, fn ($c) => $c->where('filiere_id', $filiereId))
            ->map(fn (Groupe $g) => $g->code ?: $g->nom)
            ->filter()
            ->unique()
            ->implode(', ');

        if ($codes === '') {
            $codes = $groupes->map(fn (Groupe $g) => $g->code ?: $g->nom)->filter()->unique()->implode(', ');
        }

        $fullName = trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? ''));

        return [
            'id' => (string) $apprenant->id,
            'label' => $codes !== '' ? "{$fullName} ({$codes})" : $fullName,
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
