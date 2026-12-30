<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget dédié Live Coding Tutoriel : affiche le présentateur désigné et les apprenants qui suivent.
 */
class LiveCodingTutorielWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Live Coding Tutoriel';
    }

    public function defaultLabel(): string
    {
        return 'Live Coding Tutoriel : présentateur & suiveurs';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Affiche pour chaque Live Coding actif ou prêt la personne qui présente le Live Coding ainsi que la liste des apprenants qui suivent la session.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Présentateur (READY_FOR_LIVE_CODING / IN_LIVE_CODING) + Apprenants actifs qui suivent la session';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-video';
    }

    public function defaultColorHex(): string
    {
        return '#6f42c1';
    }

    public function defaultColorReference(): ?string
    {
        return 'purple';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::TABLE;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::SUIVI_TACHES;
    }

    public function view(WidgetTypeEnum $resolvedType): string
    {
        return 'PkgWidgets::widget.types.live_coding_tutoriel';
    }

    public function defaultCrudRoute(): ?string
    {
        return $this->safeRoute('tacheAffectations.index');
    }

    public function defaultOrder(): int
    {
        return 4;
    }

    public function defaultRoles(): array
    {
        return [
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::APPRENANT_ROLE,
            Role::RESPONSABLE_FORMATION_ROLE,
            'root',
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $isAdmin = $this->hasActiveUiRole($user, [Role::RESPONSABLE_FORMATION_ROLE, 'root']);
        $isFormateur = $isAdmin || $this->hasActiveUiRole($user, [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);
        $formateurId = ($isFormateur && !$isAdmin) ? $user->formateur?->id : null;
        $apprenantId = (!$isFormateur && $this->hasActiveUiRole($user, Role::APPRENANT_ROLE)) ? $user->apprenant?->id : null;

        if (!$isFormateur && !$apprenantId) {
            return WidgetDataResult::nonCalculable(__('Profil apprenant manquant pour afficher les Live Codings.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $stats = app(TacheAffectationService::class)->getLiveCodingTutorielActif($formateurId, $apprenantId, $scopeFilters, true);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $activeItems = array_values(array_filter(
            $stats['items'] ?? [],
            static fn (array $item): bool => !empty($item['is_running']) || !empty($item['seuil_atteint'])
        ));

        if (empty($activeItems)) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun Live Coding Tutoriel actif ou prêt sur ce périmètre.'));
        }

        $sessions = [];
        foreach ($activeItems as $item) {
            $selectedRtId = $item['selected_realisation_tache_id'] ?? null;
            $realisations = $item['realisations_tache'] ?? [];
            $presenterRow = null;
            $followers = [];

            foreach ($realisations as $r) {
                $isPresenter = (!empty($selectedRtId) && (int) ($r['realisation_tache_id'] ?? 0) === (int) $selectedRtId)
                    || !empty($r['is_presenter'])
                    || in_array($r['etat_code'] ?? '', ['IN_LIVE_CODING', 'READY_FOR_LIVE_CODING'], true);

                if ($isPresenter && $presenterRow === null) {
                    $presenterRow = $r;
                    continue;
                }

                if (in_array($r['etat_code'] ?? '', ['IN_PROGRESS', 'TO_APPROVE', 'EN_EVALUATION', 'PAUSED', 'BESOIN_AIDE', 'EN_REMEDIATION', 'REVISION_NECESSAIRE', 'TODO'], true)) {
                    $followers[] = [
                        'apprenant_id' => $r['apprenant_id'] ?? null,
                        'apprenant_nom' => $r['apprenant_nom'] ?? 'Apprenant',
                        'etat_code' => $r['etat_code'] ?? 'TODO',
                        'etat_nom' => $r['etat_nom'] ?? '—',
                        'is_self' => $apprenantId !== null && (int) ($r['apprenant_id'] ?? 0) === (int) $apprenantId,
                    ];
                }
            }

            $presenterApprenantId = $presenterRow['apprenant_id'] ?? null;
            $isSelfPresenter = $apprenantId !== null && $presenterApprenantId !== null && (int) $presenterApprenantId === (int) $apprenantId;
            $isRunning = (bool) ($item['is_running'] ?? false);
            $lcAuthCtx = ['owner_formateur_id' => $item['formateur_id'] ?? null];
            $validerUrl = ($isRunning && !empty($selectedRtId))
                ? $this->safeAuthorizedRoute($user, 'realisationTaches.validerLiveCodingTutoriel', ['id' => $selectedRtId], $lcAuthCtx)
                : null;
            $lancerUrl = (!$isRunning && !empty($item['tache_affectation_id']))
                ? $this->safeAuthorizedRoute($user, 'tacheAffectations.liveCodingAction', ['id' => $item['tache_affectation_id']], $lcAuthCtx)
                : null;

            $sessions[] = [
                'tache_affectation_id' => $item['tache_affectation_id'],
                'tache_id' => $item['tache_id'],
                'tache_titre' => $item['tache_titre'],
                'tuto_url' => $item['tuto_url'] ?? null,
                'projet_titre' => $item['projet_titre'] ?? '-',
                'groupe_nom' => $item['groupe_nom'] ?? '-',
                'progression' => (int) round((float) ($item['progression'] ?? 0)),
                'seuil' => (int) ($item['seuil'] ?? 50),
                'seuil_atteint' => (bool) ($item['seuil_atteint'] ?? false),
                'is_running' => $isRunning,
                'selected_realisation_tache_id' => $selectedRtId,
                'selected_apprenant_nom' => $item['selected_apprenant_nom'] ?? ($presenterRow['apprenant_nom'] ?? null),
                'selected_statut_code' => $item['selected_statut_code'] ?? ($presenterRow['etat_code'] ?? null),
                'is_self_presenter' => $isSelfPresenter,
                'valider_url' => $validerUrl,
                'lancer_url' => $lancerUrl,
                'can_formateur_act' => $validerUrl !== null || $lancerUrl !== null,
                'followers' => $followers,
                'followers_count' => count($followers),
            ];
        }

        return WidgetDataResult::disponible([
            'count' => count($sessions),
            'sessions' => $sessions,
            'is_formateur' => $isFormateur,
            'link' => $this->safeAuthorizedRoute($user, 'tacheAffectations.index'),
        ]);
    }
}
