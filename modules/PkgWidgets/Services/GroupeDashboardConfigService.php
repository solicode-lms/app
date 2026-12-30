<?php

namespace Modules\PkgWidgets\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\GroupeDashboardConfig;
use Modules\PkgWidgets\Models\GroupeDashboardWidget;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

/**
 * Service métier de configuration du Tableau de bord Apprenant par Groupe.
 */
class GroupeDashboardConfigService
{
    protected static ?bool $cachedHasNotificationSoundColumns = null;

    public function tablesExist(): bool
    {
        try {
            return Schema::hasTable('groupe_dashboard_configs')
                && Schema::hasTable('groupe_dashboard_widgets');
        } catch (\Throwable) {
            return false;
        }
    }

    public function hasNotificationSoundColumns(): bool
    {
        if (self::$cachedHasNotificationSoundColumns !== null) {
            return self::$cachedHasNotificationSoundColumns;
        }

        try {
            $exists = Schema::hasTable('groupe_dashboard_configs')
                && Schema::hasColumn('groupe_dashboard_configs', 'is_notifications_sound_muted')
                && Schema::hasColumn('groupe_dashboard_configs', 'sound_muted_by_user_id')
                && Schema::hasColumn('groupe_dashboard_configs', 'sound_muted_at');

            if ($exists) {
                self::$cachedHasNotificationSoundColumns = true;
            }

            return $exists;
        } catch (\Throwable) {
            return false;
        }
    }

    public function canManageDashboardConfig(User $user): bool
    {
        return app(ActiveRoleService::class)->hasActiveUiRole($user, [
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            'root',
        ]);
    }

    public function isAdminScope(User $user): bool
    {
        return app(ActiveRoleService::class)->hasActiveUiRole($user, [
            Role::RESPONSABLE_FORMATION_ROLE,
            'root',
        ]);
    }

    /**
     * Détermine si l'affichage courant correspond au contexte d'un apprenant.
     */
    public function isApprenantContext(User $user): bool
    {
        $activeRoleService = app(ActiveRoleService::class);
        $activeRole = $activeRoleService->getActiveRole($user);

        if ($activeRole !== null) {
            return $activeRole === Role::APPRENANT_ROLE;
        }

        return $user->hasRole(Role::APPRENANT_ROLE) && !$user->hasAnyRole([
            Role::RESPONSABLE_FORMATION_ROLE,
            'root',
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::SURVEILLANT_GENERAL_ROLE,
            Role::CHERCHEUR_ROLE,
            'responsable',
        ]);
    }

    /**
     * Retourne le libellé lisible du ou des groupes actifs d'un apprenant (nom + code si distincts).
     */
    public function resolveApprenantGroupeLabel(User $user): ?string
    {
        if (!$this->isApprenantContext($user)) {
            return null;
        }

        $apprenant = $user->apprenant;
        if (!$apprenant) {
            return null;
        }

        $labels = $apprenant->groupes()
            ->orderBy('code')
            ->get(['groupes.id', 'groupes.code', 'groupes.nom'])
            ->map(static function (Groupe $groupe): string {
                $nom = trim((string) ($groupe->nom ?? ''));
                $code = trim((string) ($groupe->code ?? ''));
                if ($nom !== '' && $code !== '' && strcasecmp($nom, $code) !== 0) {
                    return "{$nom} ({$code})";
                }

                return $nom !== '' ? $nom : $code;
            })
            ->filter()
            ->unique()
            ->values();

        return $labels->isNotEmpty() ? $labels->implode(', ') : null;
    }

    /**
     * Retourne les groupes visibles en consultation (y compris pour le responsable de formation en lecture seule).
     *
     * @return Collection<int, Groupe>
     */
    public function getVisibleGroupes(User $user): Collection
    {
        if ($this->isAdminScope($user)) {
            return Groupe::query()->orderBy('code')->get(['id', 'code', 'nom', 'filiere_id']);
        }

        return $this->getAllowedFormateurGroupes($user);
    }

    /**
     * @return Collection<int, Groupe>
     */
    public function getAllowedFormateurGroupes(User $user): Collection
    {
        if (!$this->canManageDashboardConfig($user)) {
            return collect();
        }

        if (app(ActiveRoleService::class)->hasActiveUiRole($user, 'root')) {
            return Groupe::query()->orderBy('code')->get(['id', 'code', 'nom', 'filiere_id']);
        }

        $formateur = $user->formateur;
        if (!$formateur) {
            return collect();
        }

        return $formateur->groupes()->orderBy('code')->get(['groupes.id', 'groupes.code', 'groupes.nom', 'groupes.filiere_id']);
    }

    public function canManageGroupe(User $user, int $groupeId): bool
    {
        return $this->getAllowedFormateurGroupes($user)->contains('id', $groupeId);
    }

    /**
     * @return Collection<int, Widget>
     */
    public function getApprenantRoleWidgets(): Collection
    {
        return Widget::query()
            ->where('is_active', true)
            ->where('reference', '!=', 'ApprenantsSansTacheEnCoursWidget')
            ->whereHas('roles', static fn ($q) => $q->where('roles.name', Role::APPRENANT_ROLE))
            ->with(['sysColor', 'roles:id,name'])
            ->orderBy('ordre')
            ->orderBy('id')
            ->get();
    }

    /**
     * Résout le Projet Actif par défaut défini par le formateur pour un apprenant.
     *
     * @return array{id: int, titre: string}|null
     */
    public function resolveActiveProjetForApprenant(User $apprenantUser): ?array
    {
        if (!$this->tablesExist()) {
            return null;
        }

        $apprenant = $apprenantUser->apprenant;
        if (!$apprenant) {
            return null;
        }

        $groupeIds = $apprenant->groupes()
            ->pluck('groupes.id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if (empty($groupeIds)) {
            return null;
        }

        $allowedProjetIds = AffectationProjet::query()
            ->whereHas('realisationProjets', static fn ($q) => $q->where('apprenant_id', $apprenant->id))
            ->pluck('projet_id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($allowedProjetIds)) {
            return null;
        }

        $config = GroupeDashboardConfig::query()
            ->with('projetActif:id,titre')
            ->whereIn('groupe_id', $groupeIds)
            ->whereNotNull('projet_actif_id')
            ->whereIn('projet_actif_id', $allowedProjetIds)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        if (!$config || !$config->projet_actif_id) {
            return null;
        }

        return [
            'id' => (int) $config->projet_actif_id,
            'titre' => (string) ($config->projetActif?->titre ?? ''),
        ];
    }

    public function resolveActiveProjetIdForApprenant(User $apprenantUser): ?int
    {
        $resolved = $this->resolveActiveProjetForApprenant($apprenantUser);

        return $resolved['id'] ?? null;
    }

    /**
     * Agrège les règles de visibilité/obligation des widgets pour un apprenant multi-groupes.
     *
     * @return array<int, array{is_active: bool, is_obligatoire: bool}>
     */
    public function resolveWidgetRulesForApprenant(User $apprenantUser): array
    {
        if (!$this->tablesExist()) {
            return [];
        }

        $apprenant = $apprenantUser->apprenant;
        if (!$apprenant) {
            return [];
        }

        $groupeIds = $apprenant->groupes()
            ->pluck('groupes.id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if (empty($groupeIds)) {
            return [];
        }

        $rows = GroupeDashboardWidget::query()
            ->whereIn('groupe_id', $groupeIds)
            ->get()
            ->groupBy('widget_id');

        $groupCount = count($groupeIds);
        $rules = [];

        foreach ($rows as $widgetId => $widgetRows) {
            $hasObligatoire = $widgetRows->contains(static fn (GroupeDashboardWidget $r): bool => (bool) $r->is_obligatoire);
            if ($hasObligatoire) {
                $rules[(int) $widgetId] = [
                    'is_active' => true,
                    'is_obligatoire' => true,
                ];
                continue;
            }

            $allGroupsExplicitlyDisabled = $widgetRows->count() >= $groupCount
                && $widgetRows->every(static fn (GroupeDashboardWidget $r): bool => !$r->is_active);

            $rules[(int) $widgetId] = [
                'is_active' => !$allGroupsExplicitlyDisabled,
                'is_obligatoire' => false,
            ];
        }

        return $rules;
    }

    public function isWidgetObligatoireForUser(User $user, int $widgetId): bool
    {
        if (!$this->isApprenantContext($user)) {
            return false;
        }

        $rules = $this->resolveWidgetRulesForApprenant($user);

        return (bool) ($rules[$widgetId]['is_obligatoire'] ?? false);
    }

    /**
     * Retourne la synthèse complète d'un groupe (page de paramétrage + widget synthétique).
     *
     * @return array<string, mixed>
     */
    public function getControlSummaryForGroupe(int $groupeId): array
    {
        /** @var Groupe $groupe */
        $groupe = Groupe::query()->findOrFail($groupeId);

        $config = $this->tablesExist()
            ? GroupeDashboardConfig::query()
                ->with(array_filter([
                    'projetActif:id,titre',
                    'updatedBy:id,name',
                    $this->hasNotificationSoundColumns() ? 'soundMutedBy:id,name' : null,
                ]))
                ->where('groupe_id', $groupeId)
                ->first()
            : null;

        $apprenants = Apprenant::query()
            ->where('actif', true)
            ->whereNotNull('user_id')
            ->whereHas('groupes', static fn ($q) => $q->where('groupes.id', $groupeId))
            ->orderBy('nom')
            ->orderBy('prenom')
            ->get(['id', 'user_id', 'nom', 'prenom']);

        $apprenantIds = $apprenants->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $apprenantUserIds = $apprenants->pluck('user_id')->filter()->map(static fn ($id): int => (int) $id)->all();
        $apprenantsCount = count($apprenantIds);
        $firstApprenantId = $apprenants->first()?->id ? (int) $apprenants->first()->id : null;

        $affectations = AffectationProjet::query()
            ->with('projet:id,titre')
            ->where('groupe_id', $groupeId)
            ->orderByDesc('id')
            ->get();

        $rpCountsByAffectation = [];
        if (!empty($apprenantIds) && $affectations->isNotEmpty()) {
            $rpCountsByAffectation = RealisationProjet::query()
                ->whereIn('affectation_projet_id', $affectations->pluck('id'))
                ->whereIn('apprenant_id', $apprenantIds)
                ->select('affectation_projet_id', DB::raw('COUNT(DISTINCT apprenant_id) as c'))
                ->groupBy('affectation_projet_id')
                ->pluck('c', 'affectation_projet_id')
                ->all();
        }

        $projets = [];
        $seenProjetIds = [];
        $activeProjetMissingRpCount = 0;
        $activeProjetSeuilLc = null;

        foreach ($affectations as $aff) {
            if (!$aff->projet_id || isset($seenProjetIds[$aff->projet_id])) {
                continue;
            }
            $seenProjetIds[$aff->projet_id] = true;
            $coveredCount = (int) ($rpCountsByAffectation[$aff->id] ?? 0);
            $missingCount = max(0, $apprenantsCount - $coveredCount);
            $seuilLc = (int) ($aff->seuil_live_coding ?? 50);

            if ($config && (int) $config->projet_actif_id === (int) $aff->projet_id) {
                $activeProjetMissingRpCount = $missingCount;
                $activeProjetSeuilLc = $seuilLc;
            }

            $projets[] = [
                'affectation_projet_id' => (int) $aff->id,
                'projet_id' => (int) $aff->projet_id,
                'titre' => (string) ($aff->projet?->titre ?? ('Projet #' . $aff->projet_id)),
                'seuil_live_coding' => $seuilLc,
                'missing_rp_count' => $missingCount,
                'covered_count' => $coveredCount,
            ];
        }

        $widgets = $this->getApprenantRoleWidgets();
        $rulesByWidget = $this->tablesExist()
            ? GroupeDashboardWidget::query()
                ->where('groupe_id', $groupeId)
                ->get()
                ->keyBy('widget_id')
            : collect();

        $hiddenByWidget = [];
        if (!empty($apprenantUserIds) && $widgets->isNotEmpty()) {
            $hiddenByWidget = WidgetUtilisateur::query()
                ->whereIn('user_id', $apprenantUserIds)
                ->whereIn('widget_id', $widgets->pluck('id'))
                ->where('visible', false)
                ->select('widget_id', DB::raw('COUNT(DISTINCT user_id) as c'))
                ->groupBy('widget_id')
                ->pluck('c', 'widget_id')
                ->all();
        }

        $widgetItems = [];
        $activeCount = 0;
        $obligatoiresCount = 0;
        $totalHiddenOverrides = 0;

        foreach ($widgets as $widget) {
            /** @var GroupeDashboardWidget|null $rule */
            $rule = $rulesByWidget->get($widget->id);
            $isActive = $rule !== null ? (bool) $rule->is_active : true;
            $isObligatoire = $rule !== null ? (bool) $rule->is_obligatoire : false;
            if ($isObligatoire) {
                $isActive = true;
            }

            $hiddenByCount = ($isActive && !$isObligatoire) ? (int) ($hiddenByWidget[$widget->id] ?? 0) : 0;
            if ($isActive) {
                $activeCount++;
            }
            if ($isObligatoire) {
                $obligatoiresCount++;
            }
            $totalHiddenOverrides += $hiddenByCount;

            $sectionEnum = $widget->section instanceof WidgetSectionEnum
                ? $widget->section
                : WidgetSectionEnum::tryFrom((string) $widget->section);
            $typeEnum = $widget->type instanceof WidgetTypeEnum
                ? $widget->type
                : WidgetTypeEnum::tryFrom((string) $widget->type);

            $widgetItems[] = [
                'id' => (int) $widget->id,
                'reference' => (string) $widget->reference,
                'name' => (string) $widget->name,
                'label' => (string) ($widget->label ?? ''),
                'definition_metier' => (string) ($widget->definition_metier ?? ''),
                'icon' => (string) ($widget->icon ?: 'fas fa-chart-pie'),
                'section_value' => $sectionEnum?->value ?? (string) $widget->section,
                'section_label' => $sectionEnum?->label() ?? (string) $widget->section,
                'type_label' => $typeEnum?->label() ?? (string) $widget->type,
                'is_active' => $isActive,
                'is_obligatoire' => $isObligatoire,
                'hidden_by_count' => $hiddenByCount,
            ];
        }

        $seanceOuverteCode = null;
        try {
            if (Schema::hasTable('seance_formations') && Schema::hasTable('seance_plannings')) {
                $seance = SeanceFormation::query()
                    ->with('seancePlanning:id,groupe_id,code_seance')
                    ->whereDate('date_seance', now()->toDateString())
                    ->where('est_cloturee', false)
                    ->whereHas('seancePlanning', static fn ($q) => $q->where('groupe_id', $groupeId))
                    ->orderByDesc('id')
                    ->first();
                $seanceOuverteCode = $seance?->seancePlanning?->code_seance;
            }
        } catch (\Throwable) {
            $seanceOuverteCode = null;
        }

        return [
            'groupe_id' => (int) $groupe->id,
            'groupe_code' => (string) ($groupe->code ?: $groupe->nom),
            'groupe_nom' => (string) ($groupe->nom ?: $groupe->code),
            'projet_actif_id' => $config?->projet_actif_id ? (int) $config->projet_actif_id : null,
            'projet_actif_titre' => $config?->projetActif?->titre,
            'is_notifications_sound_muted' => $this->hasNotificationSoundColumns()
                ? (bool) ($config?->is_notifications_sound_muted ?? false)
                : false,
            'sound_muted_by_name' => $this->hasNotificationSoundColumns()
                ? $config?->soundMutedBy?->name
                : null,
            'sound_muted_at_label' => ($this->hasNotificationSoundColumns() && $config?->sound_muted_at)
                ? $config->sound_muted_at->format('d/m H:i')
                : null,
            'updated_at_label' => $config?->updated_at ? $config->updated_at->format('d/m H:i') : null,
            'updated_by_name' => $config?->updatedBy?->name,
            'apprenants_count' => $apprenantsCount,
            'first_apprenant_id' => $firstApprenantId,
            'projets' => $projets,
            'missing_rp_count' => $activeProjetMissingRpCount,
            'active_projet_seuil_lc' => $activeProjetSeuilLc,
            'seance_ouverte_code' => $seanceOuverteCode,
            'total_widgets_count' => count($widgetItems),
            'active_widgets_count' => $activeCount,
            'obligatoires_count' => $obligatoiresCount,
            'total_hidden_overrides' => $totalHiddenOverrides,
            'widgets' => $widgetItems,
        ];
    }

    /**
     * Retourne les synthèses pour tous les groupes visibles par le formateur/admin (widget synthétique).
     *
     * @param array<string, mixed> $scopeFilters
     * @return array<int, array<string, mixed>>
     */
    public function getSyntheticSummariesForUser(User $user, array $scopeFilters = []): array
    {
        $groupes = $this->getVisibleGroupes($user);
        if (!empty($scopeFilters['groupe_ids'])) {
            $allowedIds = array_map('intval', $scopeFilters['groupe_ids']);
            $groupes = $groupes->filter(static fn (Groupe $g): bool => in_array((int) $g->id, $allowedIds, true))->values();
        }

        return $groupes
            ->map(fn (Groupe $g): array => $this->getControlSummaryForGroupe((int) $g->id))
            ->values()
            ->all();
    }

    /**
     * Met à jour le Projet Actif par défaut d'un groupe.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function setActiveProjet(User $actor, int $groupeId, ?int $projetId): GroupeDashboardConfig
    {
        if (!$this->canManageGroupe($actor, $groupeId)) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à configurer ce groupe.");
        }

        if ($projetId !== null) {
            $isAssigned = AffectationProjet::query()
                ->where('groupe_id', $groupeId)
                ->where('projet_id', $projetId)
                ->exists();

            if (!$isAssigned) {
                throw ValidationException::withMessages([
                    'projet_id' => [__("Ce projet n'est pas affecté à ce groupe.")],
                ]);
            }
        }

        return GroupeDashboardConfig::updateOrCreate(
            ['groupe_id' => $groupeId],
            [
                'projet_actif_id' => $projetId,
                'updated_by_user_id' => $actor->id,
            ]
        );
    }

    /**
     * Active ou coupe le son des notifications pour tous les apprenants d'un groupe.
     *
     * @throws AuthorizationException
     */
    public function setNotificationSoundMuted(User $actor, int $groupeId, bool $muted): GroupeDashboardConfig
    {
        if (!$this->canManageGroupe($actor, $groupeId)) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à configurer ce groupe.");
        }

        $config = GroupeDashboardConfig::updateOrCreate(
            ['groupe_id' => $groupeId],
            [
                'is_notifications_sound_muted' => $muted,
                'sound_muted_by_user_id' => $muted ? $actor->id : null,
                'sound_muted_at' => $muted ? now() : null,
                'updated_by_user_id' => $actor->id,
            ]
        );

        NotificationService::bumpGroupSoundVersion();

        return $config;
    }

    /**
     * Indique si le son des notifications d'un apprenant est coupé par son formateur au niveau du groupe.
     *
     * @return array{muted_by_trainer: bool, trainer_name: ?string, groupe_label: ?string, muted_at_human: ?string}
     */
    public function resolveNotificationSoundStateForApprenant(User $apprenantUser): array
    {
        $default = [
            'muted_by_trainer' => false,
            'trainer_name' => null,
            'groupe_label' => null,
            'muted_at_human' => null,
        ];

        if (!$this->hasNotificationSoundColumns() || !$this->isApprenantContext($apprenantUser)) {
            return $default;
        }

        $apprenant = $apprenantUser->apprenant;
        if (!$apprenant) {
            return $default;
        }

        $groupeIds = $apprenant->groupes()
            ->pluck('groupes.id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if (empty($groupeIds)) {
            return $default;
        }

        $mutedConfig = GroupeDashboardConfig::query()
            ->with(['soundMutedBy:id,name', 'groupe:id,code,nom'])
            ->whereIn('groupe_id', $groupeIds)
            ->where('is_notifications_sound_muted', true)
            ->orderByDesc('sound_muted_at')
            ->orderByDesc('id')
            ->first();

        if (!$mutedConfig) {
            return $default;
        }

        return [
            'muted_by_trainer' => true,
            'trainer_name' => $mutedConfig->soundMutedBy?->name ?: __('Formateur'),
            'groupe_label' => $mutedConfig->groupe?->code ?: $mutedConfig->groupe?->nom,
            'muted_at_human' => $mutedConfig->sound_muted_at?->diffForHumans(),
        ];
    }

    /**
     * Met à jour les drapeaux `is_active` / `is_obligatoire` d'un widget apprenant pour un groupe.
     *
     * @param array{is_active?: bool, is_obligatoire?: bool} $flags
     * @throws AuthorizationException|ValidationException
     */
    public function setWidgetRule(User $actor, int $groupeId, int $widgetId, array $flags): GroupeDashboardWidget
    {
        if (!$this->canManageGroupe($actor, $groupeId)) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à configurer ce groupe.");
        }

        $widget = Widget::query()
            ->where('id', $widgetId)
            ->where('is_active', true)
            ->whereHas('roles', static fn ($q) => $q->where('roles.name', Role::APPRENANT_ROLE))
            ->first();

        if (!$widget) {
            throw ValidationException::withMessages([
                'widget_id' => [__("Ce widget n'est pas disponible pour le rôle apprenant.")],
            ]);
        }

        $existing = GroupeDashboardWidget::query()
            ->where('groupe_id', $groupeId)
            ->where('widget_id', $widgetId)
            ->first();

        $nextActive = array_key_exists('is_active', $flags)
            ? (bool) $flags['is_active']
            : ($existing ? (bool) $existing->is_active : true);
        $nextObligatoire = array_key_exists('is_obligatoire', $flags)
            ? (bool) $flags['is_obligatoire']
            : ($existing ? (bool) $existing->is_obligatoire : false);

        if (array_key_exists('is_obligatoire', $flags) && $nextObligatoire === true) {
            $nextActive = true;
        } elseif (array_key_exists('is_active', $flags) && $nextActive === false) {
            $nextObligatoire = false;
        } elseif ($nextObligatoire === true) {
            $nextActive = true;
        }

        return GroupeDashboardWidget::updateOrCreate(
            ['groupe_id' => $groupeId, 'widget_id' => $widgetId],
            [
                'is_active' => $nextActive,
                'is_obligatoire' => $nextObligatoire,
                'updated_by_user_id' => $actor->id,
            ]
        );
    }
}
