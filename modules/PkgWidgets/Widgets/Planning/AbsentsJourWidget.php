<?php

namespace Modules\PkgWidgets\Widgets\Planning;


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
        return 'Affiche en direct l\'état de présence des séances ouvertes (validés vs non validés) et liste les absents définitifs des séances clôturées du jour, par groupe et créneau (S1–S3, S1_V–S2_V). Pour l\'apprenant, affiche en lecture seule les présences et absences du jour de son groupe avec le nom du formateur.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Séances ouvertes : Validés (PRESENT + A_VERIFIER) vs Non validés (EN_ATTENTE) ; Séances clôturées : Absents (est_present = 0 ou non confirmé) ; Apprenant : lecture seule sur son groupe (tous statuts)';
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
            Role::ADMIN_ROLE,
            'root',
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $isGlobal = $user->hasAnyRole([Role::SURVEILLANT_GENERAL_ROLE, Role::ADMIN_ROLE, 'root']);
        $isFormateur = !$isGlobal && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);

        if (!$isGlobal && !$isFormateur && $user->hasRole(Role::APPRENANT_ROLE)) {
            return $this->buildApprenantResult($user, $context);
        }

        $formateurId = $isGlobal ? null : $user->formateur?->id;

        if (!$isGlobal && !$formateurId) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour calculer les absences du jour.'));
        }

        try {
            $ctx = $this->activeFilterContext($context);
            $groupeIds = $ctx ? $ctx->resolveGroupeIdsIncludingProjet() : null;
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

        foreach ($stats['items'] as $index => $item) {
            $estCloturee = (bool) $item['est_cloturee'];
            $nonValidesCount = (int) ($item['non_valides_count'] ?? 0);
            $seanceUrl = $this->safeRoute('seanceFormations.show', ['seanceFormation' => (int) $item['seance_formation_id']]);

            $rows[] = [
                $this->buildSeanceCell($item, $seanceUrl),
                $this->buildSuiviCell($item),
                $this->buildActionsCell($item, $seanceUrl),
            ];
            $rowClasses[$index] = (!$estCloturee && $nonValidesCount > 0) ? 'table-warning' : '';
        }

        $payload = [
            'count' => (int) $stats['total_absents'] + (int) ($stats['total_non_valides'] ?? 0),
            'indicators' => [
                ['label' => __('Séances'), 'value' => (int) $stats['total_seances'], 'bg' => '#e9ecef', 'color' => '#212529'],
                ['label' => __('Ouvertes'), 'value' => (int) $openCount, 'bg' => $openCount > 0 ? '#ffc107' : '#6c757d', 'color' => $openCount > 0 ? '#212529' : '#ffffff'],
                ['label' => __('Absents'), 'value' => (int) $stats['total_absents'], 'bg' => $stats['total_absents'] > 0 ? '#dc3545' : '#28a745', 'color' => '#ffffff'],
            ],
            'columns' => [__('Séance'), __('Non validés / Absents'), __('Action')],
            'rows' => $rows,
            'row_classes' => $rowClasses,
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

    private function buildSeanceCell(array $item, ?string $seanceUrl): array
    {
        $estCloturee = (bool) $item['est_cloturee'];
        $validesCount = (int) ($item['valides_count'] ?? 0);
        $totalApprenants = (int) ($item['total_apprenants'] ?? 0);

        return [
            'type' => 'stack',
            'title' => $item['groupe_nom'],
            'badges' => [
                [
                    'type' => 'badge',
                    'value' => $item['code_seance'] . ' · ' . ($estCloturee ? __('Clôturée') : __('Ouverte')),
                    'bg' => $estCloturee ? '#6c757d' : '#ffc107',
                    'color' => $estCloturee ? '#ffffff' : '#212529',
                    'url' => $seanceUrl,
                    'title' => $estCloturee ? __('Voir la feuille d\'appel') : __('Ouvrir la feuille d\'appel'),
                ],
                [
                    'type' => 'badge',
                    'value' => ($estCloturee ? __('Présents') : __('Validés')) . " : {$validesCount} / {$totalApprenants}",
                    'bg' => $validesCount > 0 ? '#28a745' : '#6c757d',
                    'color' => '#ffffff',
                ],
            ],
        ];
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

    private function buildActionsCell(array $item, ?string $seanceUrl): array
    {
        $estCloturee = (bool) $item['est_cloturee'];
        $aVerifierCount = (int) ($item['a_verifier_count'] ?? 0);
        $seanceId = (int) $item['seance_formation_id'];

        $actions = [];
        if ($seanceUrl) {
            $actions[] = [
                'type' => 'link',
                'label' => __('Appel'),
                'icon' => 'fas fa-clipboard-check',
                'class' => 'btn btn-xs btn-outline-secondary',
                'url' => $seanceUrl,
                'title' => __('Ouvrir la feuille d\'appel'),
            ];
        }
        if (!$estCloturee) {
            if ($aVerifierCount > 0 && ($validerUrl = $this->safeRoute('seanceFormations.validerConfirmes', ['id' => $seanceId]))) {
                $actions[] = [
                    'type' => 'action',
                    'label' => __('Valider confirmés'),
                    'icon' => 'fas fa-check',
                    'class' => 'btn btn-xs btn-outline-info',
                    'url' => $validerUrl,
                ];
            }
            if ($cloturerUrl = $this->safeRoute('seanceFormations.cloturer', ['id' => $seanceId])) {
                $actions[] = [
                    'type' => 'action',
                    'label' => __('Clôturer'),
                    'icon' => 'fas fa-lock',
                    'class' => 'btn btn-xs btn-outline-danger',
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
            Role::ADMIN_ROLE,
            'root',
        ]);
    }

    private function buildApprenantResult(User $user, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        $apprenant = $user->apprenant;
        if (!$apprenant) {
            return WidgetDataResult::nonCalculable(__('Profil apprenant manquant pour consulter les présences de la classe.'));
        }

        $apprenantGroupeIds = $apprenant->groupes()
            ->pluck('groupes.id')
            ->map(static fn ($id) => (int) $id)
            ->all();

        if (empty($apprenantGroupeIds)) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun groupe rattaché à votre profil apprenant.'));
        }

        $groupeIds = $apprenantGroupeIds;
        $ctx = $this->activeFilterContext($context);
        if ($ctx) {
            $projetGroupeIds = $ctx->resolveGroupeIdsIncludingProjet();
            if (!empty($projetGroupeIds)) {
                $groupeIds = array_values(array_intersect($apprenantGroupeIds, $projetGroupeIds));
                if (empty($groupeIds)) {
                    $groupeIds = [-1];
                }
            }
        }

        try {
            $stats = app(PresenceService::class)->getAbsentsDuJourParGroupeEtSeance(null, null, $groupeIds, true);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        if ($stats['total_seances'] === 0) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune séance planifiée aujourd\'hui pour votre groupe.'));
        }

        $rows = [];
        $rowClasses = [];

        foreach ($stats['items'] as $index => $item) {
            $estCloturee = (bool) $item['est_cloturee'];
            $absentsCount = (int) ($item['absents_count'] ?? 0);

            $rows[] = [
                $this->buildApprenantSeanceCell($item),
                $this->buildApprenantClasseCell($item),
            ];
            $rowClasses[$index] = (!$estCloturee && $absentsCount > 0) ? 'table-warning' : '';
        }

        $openCount = (int) $stats['open_seances_count'];
        $totalValides = (int) ($stats['total_valides'] ?? 0);
        $totalAbsents = (int) ($stats['total_absents'] ?? 0);

        $payload = [
            'count' => count($rows),
            'indicators' => [
                ['label' => __('Séances'), 'value' => (int) $stats['total_seances'], 'bg' => '#e9ecef', 'color' => '#212529'],
                ['label' => __('Ouvertes'), 'value' => $openCount, 'bg' => $openCount > 0 ? '#ffc107' : '#6c757d', 'color' => $openCount > 0 ? '#212529' : '#ffffff'],
                ['label' => __('Présents'), 'value' => $totalValides, 'bg' => $totalValides > 0 ? '#28a745' : '#6c757d', 'color' => '#ffffff'],
                ['label' => __('Absents'), 'value' => $totalAbsents, 'bg' => $totalAbsents > 0 ? '#dc3545' : '#28a745', 'color' => '#ffffff'],
            ],
            'columns' => [__('Séance'), __('Présences de la classe')],
            'rows' => $rows,
            'row_classes' => $rowClasses,
        ];

        if ($openCount > 0) {
            return WidgetDataResult::donneeIncomplete(
                __(':open séance(s) en cours — en attente de validation formateur (en cas d\'erreur, prévenez votre formateur).', [
                    'open' => $openCount,
                ]),
                $payload
            );
        }

        return WidgetDataResult::disponible($payload);
    }

    private function buildApprenantSeanceCell(array $item): array
    {
        $estCloturee = (bool) $item['est_cloturee'];
        $validesCount = (int) ($item['valides_count'] ?? 0);
        $totalApprenants = (int) ($item['total_apprenants'] ?? 0);

        return [
            'type' => 'stack',
            'title' => $item['groupe_nom'],
            'badges' => [
                [
                    'type' => 'badge',
                    'value' => $item['code_seance'] . ' · ' . ($estCloturee ? __('Clôturée') : __('Ouverte')),
                    'bg' => $estCloturee ? '#6c757d' : '#ffc107',
                    'color' => $estCloturee ? '#ffffff' : '#212529',
                ],
                [
                    'type' => 'badge',
                    'value' => ($estCloturee ? __('Présents') : __('Validés')) . " : {$validesCount} / {$totalApprenants}",
                    'bg' => $validesCount > 0 ? '#28a745' : '#6c757d',
                    'color' => '#ffffff',
                ],
            ],
            'subtitle' => __('Formateur : :nom', ['nom' => $item['formateur_nom'] ?? '-']),
        ];
    }

    private function buildApprenantClasseCell(array $item): array
    {
        $estCloturee = (bool) $item['est_cloturee'];
        $totalApprenants = (int) ($item['total_apprenants'] ?? 0);
        $absentsCount = (int) ($item['absents_count'] ?? 0);
        $nonValidesCount = (int) ($item['non_valides_count'] ?? 0);
        $aVerifierCount = (int) ($item['a_verifier_count'] ?? 0);
        $presentsCount = (int) ($item['presents_count'] ?? 0);

        $sections = [];
        if ($absentsCount > 0) {
            $sections[] = [
                'badge' => ['type' => 'badge', 'value' => __('Absents : :n', ['n' => $absentsCount]), 'bg' => '#dc3545', 'color' => '#ffffff'],
                'text' => implode(', ', $item['absents_labels'] ?? []),
            ];
        }
        if (!$estCloturee && $nonValidesCount > 0) {
            $sections[] = [
                'badge' => ['type' => 'badge', 'value' => __('En attente : :n', ['n' => $nonValidesCount]), 'bg' => '#fd7e14', 'color' => '#ffffff'],
                'text' => implode(', ', $item['non_valides_labels'] ?? []),
            ];
        }
        if ($aVerifierCount > 0) {
            $sections[] = [
                'badge' => ['type' => 'badge', 'value' => __('Confirmés (à vérifier) : :n', ['n' => $aVerifierCount]), 'bg' => '#17a2b8', 'color' => '#ffffff'],
                'text' => implode(', ', $item['a_verifier_labels'] ?? []),
            ];
        }
        if ($presentsCount > 0) {
            $sections[] = [
                'badge' => ['type' => 'badge', 'value' => __('Présents : :n', ['n' => $presentsCount]), 'bg' => '#28a745', 'color' => '#ffffff'],
                'text' => implode(', ', $item['presents_labels'] ?? []),
            ];
        }

        if ($totalApprenants === 0 || empty($sections)) {
            return ['type' => 'stack', 'badges' => [['type' => 'badge', 'value' => __('Aucun apprenant'), 'bg' => '#6c757d', 'color' => '#ffffff']]];
        }

        return ['type' => 'stack', 'sections' => $sections];
    }
}
