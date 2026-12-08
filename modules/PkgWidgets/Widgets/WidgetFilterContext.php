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

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        $isChercheur = $user->hasRole(Role::CHERCHEUR_ROLE);
        $isGlobal = $isAdmin || $isChercheur;
        $isFormateur = !$isGlobal && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);
        $isAnonymized = $isChercheur && !$isAdmin;

        if ($isGlobal) {
            return self::resolveGlobal($rawFiliere, $rawGroupe, $rawProjet, $isAnonymized);
        }

        if ($isFormateur) {
            return self::resolveFormateur($user, $rawGroupe, $rawProjet);
        }

        return self::resolveApprenant($user, $rawProjet);
    }

    private static function resolveGlobal(?int $filiereId, ?int $groupeId, ?int $projetId, bool $isAnonymized): self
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
        );
    }

    private static function resolveFormateur(User $user, ?int $groupeId, ?int $projetId): self
    {
        $formateurId = $user->formateur?->id;
        if (!$formateurId) {
            return new self(null, null, null, [-1], [-1], false, 'formateur');
        }

        $allowedGroupeIds = Groupe::query()
            ->whereHas('formateurs', fn ($q) => $q->where('formateurs.id', $formateurId))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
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

        $effectiveGroupeId = $groupeId !== null && in_array($groupeId, $allowedGroupeIds, true) ? $groupeId : null;
        $effectiveProjetId = $projetId !== null && in_array($projetId, $allowedProjetIds, true) ? $projetId : null;

        $resolvedGroupeIds = $effectiveGroupeId !== null
            ? [$effectiveGroupeId]
            : ($groupeId !== null ? [-1] : $allowedGroupeIds);

        $resolvedProjetIds = $effectiveProjetId !== null
            ? [$effectiveProjetId]
            : ($projetId !== null ? [-1] : $allowedProjetIds);

        return new self(
            filiereId: null,
            groupeId: $effectiveGroupeId,
            projetId: $effectiveProjetId,
            resolvedGroupeIds: !empty($resolvedGroupeIds) ? $resolvedGroupeIds : [-1],
            resolvedProjetIds: !empty($resolvedProjetIds) ? $resolvedProjetIds : [-1],
            isAnonymized: false,
            roleScope: 'formateur',
        );
    }

    private static function resolveApprenant(User $user, ?int $projetId): self
    {
        $apprenantId = $user->apprenant?->id;
        if (!$apprenantId) {
            return new self(null, null, null, [], [-1], false, 'apprenant');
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
        );
    }

    /**
     * Retourne les options disponibles pour le bandeau de filtres contextuels selon le rôle.
     *
     * @return array<string, mixed>
     */
    public static function optionsForUser(User $user, ?int $filiereId = null, ?int $groupeId = null): array
    {
        if (!app(\Modules\PkgWidgets\Services\WidgetUtilisateurService::class)->userHasRechercheWidgets($user)) {
            return [
                'enabled' => false,
                'roleScope' => 'none',
                'canFilterFiliere' => false,
                'canFilterGroupe' => false,
                'canFilterProjet' => false,
                'isAnonymized' => false,
                'filieres' => [],
                'groupes' => [],
                'projets' => [],
            ];
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root', 'responsable']);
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
            $groupes = $formateurId
                ? Groupe::query()
                    ->whereHas('formateurs', fn ($q) => $q->where('formateurs.id', $formateurId))
                    ->orderBy('code')
                    ->get(['id', 'code', 'nom'])
                    ->map(fn (Groupe $g) => ['id' => (string) $g->id, 'label' => $g->code ?: $g->nom])
                    ->values()->all()
                : [];

            $allowedGroupeIds = array_map(fn ($g) => (int) $g['id'], $groupes);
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
            if ($groupeId && in_array($groupeId, $allowedGroupeIds, true)) {
                $projetsQuery->whereHas('affectationProjets', fn ($q) => $q->where('groupe_id', $groupeId));
            }
            $projets = $projetsQuery->get(['id', 'titre'])
                ->map(fn (Projet $p) => ['id' => (string) $p->id, 'label' => $p->titre])
                ->values()->all();

            return [
                'enabled' => true,
                'roleScope' => 'formateur',
                'canFilterFiliere' => false,
                'canFilterGroupe' => true,
                'canFilterProjet' => true,
                'isAnonymized' => false,
                'filieres' => [],
                'groupes' => $groupes,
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
            'canFilterProjet' => count($projets) > 0,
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
}
