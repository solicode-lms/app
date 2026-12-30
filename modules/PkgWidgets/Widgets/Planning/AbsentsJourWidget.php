<?php

namespace Modules\PkgWidgets\Widgets\Planning;


use Illuminate\Support\Facades\Auth;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Throwable;

/**
 * Widget W-01 : Absents du jour regroupés par groupe et créneau (sans sous-groupe).
 */
class AbsentsJourWidget extends AbstractWidget
{
    public function defaultGuideAnchor(): ?string
    {
        $user = Auth::user();
        if ($user instanceof User) {
            $activeRoleService = app(ActiveRoleService::class);
            if ($activeRoleService->hasActiveUiRole($user, Role::SURVEILLANT_GENERAL_ROLE)) {
                return 'assiduite-et-seances';
            }
            if ($this->isOnlyApprenant($user) || $activeRoleService->getActiveRole($user) === Role::APPRENANT_ROLE) {
                return 'demarrage-et-absence';
            }
        }

        return 'suivi-accompagnement-vs-besoin-aide';
    }

    public function defaultName(): string
    {
        return 'Absents du jour';
    }

    public function defaultLabel(): string
    {
        return 'Absents du jour par groupe et séance';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Affiche en direct l\'état de présence des séances ouvertes (validés vs non validés) et liste les absents définitifs des séances clôturées du jour, par groupe et créneau (S1–S3, S1_V–S2_V). Pour l\'apprenant, affiche en lecture seule la même vue sans colonne Action sur son groupe.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Séances ouvertes : Validés (PRESENT + A_VERIFIER) vs Non validés (EN_ATTENTE) ; Séances clôturées : Absents (est_present = 0 ou non confirmé) ; Apprenant : lecture seule sans Action sur son groupe';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-user-times';
    }

    public function defaultColorHex(): string
    {
        return '#dc3545';
    }

    public function defaultColorReference(): ?string
    {
        return 'danger';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::TABLE;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::PLANNING;
    }

    public function defaultCrudRoute(): ?string
    {
        return null;
    }

    public function defaultDetailRoute(User $user, ?WidgetFilterContext $context = null): ?string
    {
        if ($this->isOnlyApprenant($user)) {
            return null;
        }

        return $this->safeRoute('presences.index');
    }

    public function defaultOrder(): int
    {
        return 1;
    }

    public function defaultRoles(): array
    {
        return [
            Role::SURVEILLANT_GENERAL_ROLE,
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

        $isGlobal = $this->hasActiveUiRole($user, [Role::SURVEILLANT_GENERAL_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root']);
        $isFormateur = !$isGlobal && $this->hasActiveUiRole($user, [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);
        $isReadOnlyApprenant = !$isGlobal && !$isFormateur && $this->hasActiveUiRole($user, Role::APPRENANT_ROLE);

        $formateurId = null;
        $groupeIds = null;

        if ($isReadOnlyApprenant) {
            $groupeIds = $this->resolveApprenantGroupeIds($user, $context);
            if ($groupeIds === null) {
                return WidgetDataResult::nonCalculable(__('Profil apprenant manquant pour consulter les absences du jour.'));
            }
            if (empty($groupeIds)) {
                return WidgetDataResult::aucunEnregistrement(__('Aucun groupe rattaché à votre profil apprenant.'));
            }
        } else {
            $formateurId = $isGlobal ? null : $user->formateur?->id;
            if (!$isGlobal && !$formateurId) {
                return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour calculer les absences du jour.'));
            }

            $ctx = $this->activeFilterContext($context);
            $groupeIds = $ctx ? $ctx->resolveGroupeIdsIncludingProjet() : null;
        }

        try {
            $stats = app(PresenceService::class)->getAbsentsDuJourParGroupeEtSeance($formateurId, null, $groupeIds);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if ($stats['total_seances'] === 0) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune séance planifiée aujourd\'hui.'));
        }

        $openCount = $stats['open_seances_count'];
        if ($openCount === 0 && $stats['total_absents'] === 0) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun absent aujourd\'hui — toutes les séances du jour sont clôturées.'));
        }

        $rows = [];
        $rowClasses = [];
        $rowFilters = [];

        foreach ($stats['items'] as $index => $item) {
            $estCloturee = (bool) $item['est_cloturee'];
            $nonValidesCount = (int) ($item['non_valides_count'] ?? 0);
            $absentsCount = (int) ($item['absents_count'] ?? 0);
            $seanceUrl = $isReadOnlyApprenant
                ? null
                : $this->safeAuthorizedRoute($user, 'seanceFormations.show', ['seanceFormation' => (int) $item['seance_formation_id']]);

            $row = [
                $this->buildSeanceCell($item, $seanceUrl, $isReadOnlyApprenant),
                $this->buildSuiviCell($item),
            ];
            if (!$isReadOnlyApprenant) {
                $row[] = $this->buildActionsCell($user, $item, $seanceUrl);
            }

            $rows[] = $row;
            $rowClasses[$index] = (!$estCloturee && $nonValidesCount > 0) ? 'aui-table-row-warning' : '';
            $tags = [];
            if (!$estCloturee) {
                $tags[] = 'ouvertes';
            }
            if ($absentsCount > 0) {
                $tags[] = 'absents';
            }
            $rowFilters[$index] = $tags;
        }

        $columns = $isReadOnlyApprenant
            ? [__('Séance'), __('Non validés / Absents')]
            : [__('Séance'), __('Non validés / Absents'), __('Action')];

        $payload = [
            'count' => (int) $stats['total_absents'] + (int) ($stats['total_non_valides'] ?? 0),
            'indicators' => [
                ['label' => __('Séances'), 'value' => (int) $stats['total_seances'], 'bg' => '#e9ecef', 'color' => '#212529', 'filter_key' => 'all'],
                ['label' => __('Ouvertes'), 'value' => (int) $openCount, 'bg' => $openCount > 0 ? '#ffc107' : '#6c757d', 'color' => $openCount > 0 ? '#212529' : '#ffffff', 'filter_key' => 'ouvertes'],
                ['label' => __('Absents'), 'value' => (int) $stats['total_absents'], 'bg' => $stats['total_absents'] > 0 ? '#dc3545' : '#28a745', 'color' => '#ffffff', 'filter_key' => 'absents'],
            ],
            'columns' => $columns,
            'rows' => $rows,
            'row_classes' => $rowClasses,
            'row_filters' => $rowFilters,
        ];

        if ($openCount > 0) {
            return WidgetDataResult::donneeIncomplete(
                __(':open séance(s) ouverte(s) : :valides présence(s) validée(s), :non_valides non validée(s).', [
                    'open' => $openCount,
                    'valides' => (int) ($stats['open_valides_count'] ?? 0),
                    'non_valides' => (int) ($stats['open_non_valides_count'] ?? 0),
                ]),
                $payload
            );
        }

        return WidgetDataResult::disponible($payload);
    }

    private function buildSeanceCell(array $item, ?string $seanceUrl, bool $showFormateur = false): array
    {
        $estCloturee = (bool) $item['est_cloturee'];
        $validesCount = (int) ($item['valides_count'] ?? 0);
        $totalApprenants = (int) ($item['total_apprenants'] ?? 0);

        $firstBadge = [
            'type' => 'badge',
            'value' => $item['code_seance'] . ' · ' . ($estCloturee ? __('Clôturée') : __('Ouverte')),
            'bg' => $estCloturee ? '#6c757d' : '#ffc107',
            'color' => $estCloturee ? '#ffffff' : '#212529',
        ];
        if ($seanceUrl !== null) {
            $firstBadge['url'] = $seanceUrl;
            $firstBadge['title'] = $estCloturee ? __('Voir la feuille d\'appel') : __('Ouvrir la feuille d\'appel');
        }

        $cell = [
            'type' => 'stack',
            'title' => $item['groupe_nom'],
            'badges' => [
                $firstBadge,
                [
                    'type' => 'badge',
                    'value' => ($estCloturee ? __('Présents') : __('Validés')) . " : {$validesCount} / {$totalApprenants}",
                    'bg' => $validesCount > 0 ? '#28a745' : '#6c757d',
                    'color' => '#ffffff',
                ],
            ],
        ];

        if ($showFormateur) {
            $cell['subtitle'] = __('Formateur : :nom', ['nom' => $item['formateur_nom'] ?? '-']);
        }

        return $cell;
    }

    private function buildSuiviCell(array $item): array
    {
        $estCloturee = (bool) $item['est_cloturee'];
        $absentsCount = (int) ($item['absents_count'] ?? 0);

        if ($estCloturee) {
            return [
                'type' => 'stack',
                'sections' => [[
                    'badge' => ['type' => 'badge', 'value' => __('Absents : :n', ['n' => $absentsCount]), 'bg' => '#dc3545', 'color' => '#ffffff'],
                    'text' => implode(', ', $item['absents_labels'] ?? []),
                ]],
            ];
        }

        $totalApprenants = (int) ($item['total_apprenants'] ?? 0);
        $nouveauxCount = (int) ($item['non_valides_nouveaux_count'] ?? $item['non_valides_count'] ?? 0);
        $nouveauxLabels = $item['non_valides_nouveaux_labels'] ?? $item['non_valides_labels'] ?? [];
        $dejaAbsentsCount = (int) ($item['non_valides_deja_absents_count'] ?? 0);
        $dejaAbsentsLabels = $item['non_valides_deja_absents_labels'] ?? [];

        $sections = [];
        if ($nouveauxCount > 0) {
            $sections[] = [
                'badge' => ['type' => 'badge', 'value' => __('Non validés : :n', ['n' => $nouveauxCount]), 'bg' => '#fd7e14', 'color' => '#ffffff'],
                'text' => implode(', ', $nouveauxLabels),
            ];
        }
        if ($absentsCount > 0) {
            $sections[] = [
                'badge' => ['type' => 'badge', 'value' => __('Absents : :n', ['n' => $absentsCount]), 'bg' => '#dc3545', 'color' => '#ffffff'],
                'text' => implode(', ', $item['absents_labels'] ?? []),
            ];
        }
        if ($dejaAbsentsCount > 0) {
            $codes = implode(', ', $item['precedent_codes'] ?? []);
            $codesSuffix = $codes !== '' ? " ({$codes})" : '';
            $badgeLabel = ($item['precedent_source'] ?? null) === 'seance_passee'
                ? __('Non validés · Absents séance passée:codes : :n', ['codes' => $codesSuffix, 'n' => $dejaAbsentsCount])
                : __('Non validés · Absents hier:codes : :n', ['codes' => $codesSuffix, 'n' => $dejaAbsentsCount]);
            $sections[] = [
                'badge' => ['type' => 'badge', 'value' => $badgeLabel, 'bg' => '#6c757d', 'color' => '#ffffff'],
                'text' => implode(', ', $dejaAbsentsLabels),
            ];
        }

        if ($totalApprenants === 0) {
            return ['type' => 'stack', 'badges' => [['type' => 'badge', 'value' => __('Aucun apprenant'), 'bg' => '#6c757d', 'color' => '#ffffff']]];
        }
        if (empty($sections)) {
            return ['type' => 'stack', 'badges' => [['type' => 'badge', 'value' => __('Tous validés (0)'), 'bg' => '#28a745', 'color' => '#ffffff']]];
        }

        return ['type' => 'stack', 'sections' => $sections];
    }

    private function buildActionsCell(User $user, array $item, ?string $seanceUrl): array
    {
        $estCloturee = (bool) $item['est_cloturee'];
        $aVerifierCount = (int) ($item['a_verifier_count'] ?? 0);
        $seanceId = (int) $item['seance_formation_id'];
        $authCtx = [
            'owner_formateur_id' => $item['formateur_id'] ?? null,
        ];

        $actions = [];
        if ($seanceUrl) {
            $actions[] = [
                'type' => 'link',
                'label' => __('Appel'),
                'icon' => 'fas fa-clipboard-check',
                'class' => 'aui-btn aui-btn-xs aui-btn-secondary',
                'url' => $seanceUrl,
                'title' => __('Ouvrir la feuille d\'appel'),
            ];
        }
        if (!$estCloturee) {
            if ($aVerifierCount > 0 && ($validerUrl = $this->safeAuthorizedRoute($user, 'seanceFormations.validerConfirmes', ['id' => $seanceId], $authCtx))) {
                $actions[] = [
                    'type' => 'action',
                    'label' => __('Valider confirmés'),
                    'icon' => 'fas fa-check',
                    'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                    'url' => $validerUrl,
                ];
            }
            if ($cloturerUrl = $this->safeAuthorizedRoute($user, 'seanceFormations.cloturer', ['id' => $seanceId], $authCtx)) {
                $actions[] = [
                    'type' => 'action',
                    'label' => __('Clôturer'),
                    'icon' => 'fas fa-lock',
                    'class' => 'aui-btn aui-btn-xs aui-btn-danger-soft',
                    'url' => $cloturerUrl,
                ];
            }
        }

        return ['type' => 'actions', 'items' => $actions];
    }

    private function isOnlyApprenant(User $user): bool
    {
        return $user->hasRole(Role::APPRENANT_ROLE) && !$user->hasAnyRole([
            Role::SURVEILLANT_GENERAL_ROLE,
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::RESPONSABLE_FORMATION_ROLE,
            'root',
        ]);
    }

    /**
     * Résout les groupes autorisés pour un apprenant, intersectés avec un éventuel filtre Projet.
     *
     * @return array<int, int>|null `null` si profil apprenant manquant
     */
    private function resolveApprenantGroupeIds(User $user, ?WidgetFilterContext $context): ?array
    {
        $apprenant = $user->apprenant;
        if (!$apprenant) {
            return null;
        }

        $apprenantGroupeIds = $apprenant->groupes()
            ->pluck('groupes.id')
            ->map(static fn ($id) => (int) $id)
            ->all();

        if (empty($apprenantGroupeIds)) {
            return [];
        }

        $ctx = $this->activeFilterContext($context);
        if (!$ctx) {
            return $apprenantGroupeIds;
        }

        if ($ctx->resolvedProjetIds === [-1]) {
            return [-1];
        }

        $projetGroupeIds = $ctx->resolveGroupeIdsIncludingProjet();
        if (empty($projetGroupeIds)) {
            return $apprenantGroupeIds;
        }

        $intersect = array_values(array_intersect($apprenantGroupeIds, $projetGroupeIds));

        return !empty($intersect) ? $intersect : [-1];
    }
}
