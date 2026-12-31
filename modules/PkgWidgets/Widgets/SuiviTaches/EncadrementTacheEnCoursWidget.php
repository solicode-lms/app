<?php

namespace Modules\PkgWidgets\Widgets\SuiviTaches;

use Illuminate\Support\Carbon;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget Formateur : Encadrement des tâches en cours vers le Live Coding (2 colonnes, sans doublon W-03).
 */
class EncadrementTacheEnCoursWidget extends AbstractWidget
{
    public function defaultGuideAnchor(): ?string
    {
        return 'validation-pairs-n1';
    }

    public function defaultName(): string
    {
        return 'Encadrement tâche en cours';
    }

    public function defaultLabel(): string
    {
        return 'Encadrement tâche en cours & Live Coding';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Suit les tâches en encadrement (avant Live Coding tutoriel ou post-Live Coding non encore à 100 %) avec jauge vers le seuil et apprenants IN_PROGRESS triés par début.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Apprenants IN_PROGRESS (hors ABSENT/PAUSED) sur tâches en encadrement, triés par début croissant';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-tasks';
    }

    public function defaultColorHex(): string
    {
        return '#ffc107';
    }

    public function defaultColorReference(): ?string
    {
        return 'warning';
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
        return 'PkgWidgets::widget.types.encadrement_tache_en_cours';
    }

    public function defaultCrudRoute(): ?string
    {
        return $this->safeRoute('realisationTaches.index', [
            'filter.realisationTache.etatRealisationTache.WorkflowTache.Code' => WorkflowTacheEnum::IN_PROGRESS->value,
        ]);
    }

    public function defaultOrder(): int
    {
        return 3;
    }

    public function defaultRoles(): array
    {
        return [
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::RESPONSABLE_FORMATION_ROLE,
            'root',
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $scope = $this->resolveDataScope($user);
        if ($scope['is_apprenant']) {
            return WidgetDataResult::accesInterdit();
        }
        $formateurId = $scope['formateur_id'];

        if ($scope['is_formateur'] && !$formateurId) {
            return WidgetDataResult::nonCalculable(__('Profil formateur manquant pour charger l’encadrement.'));
        }

        try {
            $scopeFilters = $this->activeFilterContext($context)?->toScopeFilters() ?? [];
            $statResult = app(\Modules\PkgStatistiques\Services\StatEngine::class)->resolve(
                \Modules\PkgStatistiques\Services\Providers\EncadrementStatsProvider::KEY,
                $this->buildStatScope($user, $context)
            );
            $lcStats = $statResult->payload['raw'] ?? ['has_live_coding_tasks' => false, 'items' => []];
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $rows = [];
        $rowFilters = [];
        $liveCodingSummaries = [];
        $groupDefinitions = [
            'in_progress' => [
                'key' => 'in_progress',
                'label' => __('En cours de réalisation'),
                'icon' => 'fas fa-spinner',
                'color' => 'info',
                'default_open' => true,
            ],
            'live_coding' => [
                'key' => 'live_coding',
                'label' => __('Live Coding / Prêt'),
                'icon' => 'fas fa-video',
                'color' => 'indigo',
                'default_open' => false,
            ],
            'submitted' => [
                'key' => 'submitted',
                'label' => __('À valider / Soumis'),
                'icon' => 'fas fa-check-circle',
                'color' => 'info',
                'default_open' => false,
            ],
            'besoin_aide' => [
                'key' => 'besoin_aide',
                'label' => __("Besoin d'aide / Révision"),
                'icon' => 'fas fa-life-ring',
                'color' => 'warning',
                'default_open' => false,
            ],
            'paused' => [
                'key' => 'paused',
                'label' => __('En pause (exclus)'),
                'icon' => 'fas fa-pause-circle',
                'color' => 'warning',
                'default_open' => false,
            ],
            'other' => [
                'key' => 'other',
                'label' => __('Autres états (Validés, À faire, Absents)'),
                'icon' => 'fas fa-layer-group',
                'color' => 'secondary',
                'default_open' => false,
            ],
        ];
        $groupedBuckets = [];
        foreach (array_keys($groupDefinitions) as $gKey) {
            $groupedBuckets[$gKey] = ['rows' => [], 'row_filters' => []];
        }

        $isMultiProjets = count($lcStats['items'] ?? []) > 1;
        $situationCounts = [
            'live_coding' => 0,
            'in_progress' => 0,
            'paused' => 0,
            'submitted' => 0,
            'besoin_aide' => 0,
        ];

        foreach (($lcStats['items'] ?? []) as $lcItem) {
            $realisations = $lcItem['realisations_tache'] ?? ($lcItem['apprenants_en_cours'] ?? []);
            $ownerFormateurId = $lcItem['formateur_id'] ?? null;
            $lcAuthCtx = ['owner_formateur_id' => $ownerFormateurId];
            $taId = $lcItem['tache_affectation_id'] ?? null;
            $seuilUpdateUrl = (!empty($taId) && empty($lcItem['is_running']))
                ? $this->safeAuthorizedRoute($user, 'tacheAffectations.updateSeuilLiveCoding', ['id' => $taId], $lcAuthCtx)
                : null;
            $liveCodingActionUrl = (!empty($taId) && !empty($lcItem['is_live_coding_task']))
                ? $this->safeAuthorizedRoute($user, 'tacheAffectations.liveCodingAction', ['id' => $taId], $lcAuthCtx)
                : null;

            $consultClassParams = [
                'filters' => array_filter([
                    'RealisationProjet.Affectation_projet_id' => $lcItem['affectation_projet_id'] ?? null,
                    'tache_id' => $lcItem['tache_id'] ?? null,
                ], static fn ($v) => $v !== null),
            ];
            $alertDeadlineIso = $lcItem['live_coding_alert_deadline_iso'] ?? null;
            $alertSentAt = $lcItem['live_coding_alert_sent_at'] ?? null;
            $alertRemainingSeconds = null;
            if (
                !empty($lcItem['is_running'])
                && ($lcItem['selected_statut_code'] ?? null) === WorkflowTacheEnum::READY_FOR_LIVE_CODING->value
                && !empty($alertDeadlineIso)
            ) {
                try {
                    $alertRemainingSeconds = max(0, (int) now()->diffInSeconds(Carbon::parse($alertDeadlineIso), false));
                } catch (Throwable) {
                    $alertRemainingSeconds = null;
                }
            }
            $liveCodingSummaries[] = [
                'mode' => $lcItem['mode'] ?? 'live_coding_n1',
                'parcours_code' => $lcItem['parcours_code'] ?? 'N1',
                'tache_affectation_id' => $taId,
                'affectation_projet_id' => $lcItem['affectation_projet_id'] ?? null,
                'tache_id' => $lcItem['tache_id'],
                'tache_titre' => $lcItem['tache_titre'],
                'tuto_url' => $lcItem['tuto_url'] ?: $this->safeAuthorizedRoute($user, 'taches.index', ['contextKey' => 'tache.index', 'action' => 'show', 'id' => $lcItem['tache_id']]),
                'consult_class_url' => $this->safeAuthorizedRoute($user, 'realisationTaches.index', $consultClassParams),
                'seuil_update_url' => $seuilUpdateUrl,
                'live_coding_action_url' => $liveCodingActionUrl,
                'projet_id' => $lcItem['projet_id'] ?? null,
                'projet_titre' => $lcItem['projet_titre'],
                'groupe_nom' => $lcItem['groupe_nom'],
                'progression' => (int) round((float) $lcItem['progression']),
                'progression_seuil_cible' => (int) floor((float) $lcItem['progression']),
                'seuil' => (int) $lcItem['seuil'],
                'seuil_atteint' => (bool) $lcItem['seuil_atteint'],
                'manquants_pour_seuil' => (int) ($lcItem['manquants_pour_seuil'] ?? 0),
                'is_live_coding_task' => (bool) ($lcItem['is_live_coding_task'] ?? false),
                'date_live_coding_planifiee_hhmm' => $lcItem['date_live_coding_planifiee_hhmm'] ?? null,
                'realisees_count' => (int) $lcItem['realisees_count'],
                'actives_count' => (int) $lcItem['actives_count'],
                'in_live_coding_count' => (int) ($lcItem['in_live_coding_count'] ?? 0),
                'in_progress_count' => (int) ($lcItem['in_progress_count'] ?? 0),
                'paused_count' => (int) ($lcItem['paused_count'] ?? 0),
                'is_running' => (bool) $lcItem['is_running'],
                'selected_statut_code' => $lcItem['selected_statut_code'] ?? null,
                'selected_apprenant_nom' => $lcItem['selected_apprenant_nom'],
                'selected_realisation_tache_id' => $lcItem['selected_realisation_tache_id'],
                'live_coding_alert_delay_minutes' => (int) ($lcItem['live_coding_alert_delay_minutes'] ?? 5),
                'live_coding_alert_deadline_iso' => $alertDeadlineIso,
                'live_coding_alert_remaining_seconds' => $alertRemainingSeconds,
                'live_coding_alert_sent_at' => $alertSentAt,
            ];

            foreach ($realisations as $appRow) {
                $etatCode = $appRow['etat_code'] ?? WorkflowTacheEnum::IN_PROGRESS->value;
                $etatColor = match ($etatCode) {
                    WorkflowTacheEnum::IN_PROGRESS->value => ['#007bff', '#ffffff'],
                    WorkflowTacheEnum::PAUSED->value => ['#ffc107', '#212529'],
                    WorkflowTacheEnum::ABSENT->value => ['#dc3545', '#ffffff'],
                    WorkflowTacheEnum::NOT_VALIDATED->value => ['#fd7e14', '#ffffff'],
                    WorkflowTacheEnum::BESOIN_AIDE->value => ['#fd7e14', '#ffffff'],
                    WorkflowTacheEnum::APPROVED->value, WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value => ['#28a745', '#ffffff'],
                    WorkflowTacheEnum::TO_APPROVE->value, WorkflowTacheEnum::EN_EVALUATION->value => ['#17a2b8', '#ffffff'],
                    WorkflowTacheEnum::IN_LIVE_CODING->value, WorkflowTacheEnum::READY_FOR_LIVE_CODING->value, WorkflowTacheEnum::A_VALIDER_LIVE_CODING->value => ['#6f42c1', '#ffffff'],
                    default => ['#6c757d', '#ffffff'],
                };

                $badges = [
                    ['type' => 'badge', 'value' => $appRow['etat_nom'] ?? $etatCode, 'bg' => $etatColor[0], 'color' => $etatColor[1]],
                ];
                if (!empty($appRow['is_presenter']) || in_array($etatCode, WorkflowTacheEnum::liveCodingValues(), true)) {
                    $badges[] = ['type' => 'badge', 'value' => __('Présentateur Live Coding'), 'bg' => '#6f42c1', 'color' => '#ffffff'];
                } elseif (!empty($lcItem['is_running']) && in_array($etatCode, [
                    WorkflowTacheEnum::IN_PROGRESS->value,
                    WorkflowTacheEnum::TO_APPROVE->value,
                    WorkflowTacheEnum::EN_EVALUATION->value,
                    WorkflowTacheEnum::PAUSED->value,
                    WorkflowTacheEnum::BESOIN_AIDE->value,
                ], true)) {
                    $badges[] = ['type' => 'badge', 'value' => __('Suit le Live Coding'), 'bg' => '#0dcaf0', 'color' => '#212529'];
                }
                if ($etatCode === WorkflowTacheEnum::PAUSED->value) {
                    $badges[] = ['type' => 'badge', 'value' => __('Exclu du seuil attendu'), 'bg' => '#fff3cd', 'color' => '#664d03'];
                }
                if ($etatCode === WorkflowTacheEnum::IN_PROGRESS->value) {
                    $badges[] = ['type' => 'badge', 'value' => __('Début : :d', ['d' => $appRow['date_debut_label']]), 'bg' => '#17a2b8', 'color' => '#ffffff'];
                }
                $badges[] = ['type' => 'badge', 'value' => __('Tâches : :t', ['t' => $appRow['taches_validees_projet']]), 'bg' => '#6c757d', 'color' => '#ffffff'];
                if ($appRow['progression_competence_pct'] !== null) {
                    $badges[] = ['type' => 'badge', 'value' => __('Compétence : :p%', ['p' => $appRow['progression_competence_pct']]), 'bg' => '#28a745', 'color' => '#ffffff'];
                }

                $situationKey = match ($etatCode) {
                    WorkflowTacheEnum::IN_LIVE_CODING->value, WorkflowTacheEnum::READY_FOR_LIVE_CODING->value, WorkflowTacheEnum::A_VALIDER_LIVE_CODING->value => 'live_coding',
                    WorkflowTacheEnum::IN_PROGRESS->value => 'in_progress',
                    WorkflowTacheEnum::PAUSED->value => 'paused',
                    WorkflowTacheEnum::TO_APPROVE->value, WorkflowTacheEnum::EN_EVALUATION->value => 'submitted',
                    WorkflowTacheEnum::BESOIN_AIDE->value, WorkflowTacheEnum::REVISION_NECESSAIRE->value => 'besoin_aide',
                    default => 'other',
                };
                if (isset($situationCounts[$situationKey])) {
                    $situationCounts[$situationKey]++;
                }
                $rowTags = [$situationKey];
                if (!empty($lcItem['projet_id'])) {
                    $rowTags[] = 'projet_' . $lcItem['projet_id'];
                }
                $rowFilters[] = $rowTags;

                $encFilterParams = [
                    'filters' => array_filter([
                        'RealisationProjet.Affectation_projet_id' => $lcItem['affectation_projet_id'] ?? null,
                        'tache_id' => $lcItem['tache_id'] ?? null,
                        'RealisationProjet.Apprenant_id' => $appRow['apprenant_id'] ?? null,
                    ], static fn ($v) => $v !== null),
                ];

                $actions = [];
                $consultUrl = $this->safeAuthorizedRoute($user, 'realisationTaches.index', $encFilterParams);
                if ($consultUrl !== null) {
                    $actions[] = [
                        'type' => 'link',
                        'label' => __('Consulter'),
                        'icon' => 'fas fa-eye',
                        'title' => __('Ouvrir la réalisation de cet apprenant dans l’index'),
                        'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                        'external' => true,
                        'url' => $consultUrl,
                    ];
                }

                if (
                    $liveCodingActionUrl !== null
                    && empty($lcItem['is_running'])
                    && in_array($etatCode, [
                        WorkflowTacheEnum::TO_APPROVE->value,
                        WorkflowTacheEnum::EN_EVALUATION->value,
                        WorkflowTacheEnum::APPROVED->value,
                        WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value,
                        WorkflowTacheEnum::IN_PROGRESS->value,
                        WorkflowTacheEnum::PAUSED->value,
                        WorkflowTacheEnum::BESOIN_AIDE->value,
                    ], true)
                ) {
                    $actions[] = [
                        'type' => 'action',
                        'label' => __('Choisir Live Coding'),
                        'icon' => 'fas fa-video',
                        'title' => __('Désigner cet apprenant pour présenter le Live Coding'),
                        'class' => 'aui-btn aui-btn-xs aui-btn-primary-soft',
                        'url' => $liveCodingActionUrl,
                        'payload' => [
                            'lancer_maintenant' => true,
                            'realisation_tache_id' => $appRow['realisation_tache_id'],
                        ],
                    ];
                }

                if ($etatCode === WorkflowTacheEnum::IN_PROGRESS->value) {
                    $pauseUrl = $this->safeAuthorizedRoute(
                        $user,
                        'realisationTaches.mettreEnPauseDepuisWidget',
                        ['id' => $appRow['realisation_tache_id']],
                        $lcAuthCtx
                    );
                    if ($pauseUrl !== null) {
                        $actions[] = [
                            'type' => 'action',
                            'label' => __('Mettre en pause'),
                            'icon' => 'fas fa-pause',
                            'title' => __('Met en pause et exclut cet apprenant des apprenants attendus pour le seuil Live Coding'),
                            'class' => 'aui-btn aui-btn-xs aui-btn-warning-soft',
                            'url' => $pauseUrl,
                        ];
                    }
                }

                $canValidateLiveCoding = !empty($lcItem['is_running'])
                    && !empty($lcItem['selected_realisation_tache_id'])
                    && (int) $lcItem['selected_realisation_tache_id'] === (int) $appRow['realisation_tache_id'];

                if ($canValidateLiveCoding) {
                    $validerLcUrl = $this->safeAuthorizedRoute(
                        $user,
                        'realisationTaches.validerLiveCodingTutoriel',
                        ['id' => $appRow['realisation_tache_id']],
                        $lcAuthCtx
                    );
                    if ($validerLcUrl !== null) {
                        $actions[] = [
                            'type' => 'action',
                            'label' => __('Valider Live Coding'),
                            'icon' => 'fas fa-check-double',
                            'class' => 'aui-btn aui-btn-xs aui-btn-success-soft',
                            'url' => $validerLcUrl,
                        ];
                    }
                }

                if (
                    ($lcItem['mode'] ?? 'live_coding_n1') === 'live_coding_n1'
                    && !empty($lcItem['is_running'])
                    && !in_array($etatCode, [
                        WorkflowTacheEnum::APPROVED->value,
                        WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value,
                        WorkflowTacheEnum::NOT_VALIDATED->value,
                        WorkflowTacheEnum::ABSENT->value,
                    ], true)
                ) {
                    $nonValideUrl = $this->safeAuthorizedRoute(
                        $user,
                        'realisationTaches.mettreEnNonValideDepuisWidget',
                        ['id' => $appRow['realisation_tache_id']],
                        $lcAuthCtx
                    );
                    if ($nonValideUrl !== null) {
                        $nonValideReason = __('L’apprenant n’est pas assis avec le présentateur de Live Coding devant l’écran.');
                        $actions[] = [
                            'type' => 'action',
                            'label' => __('Non valide'),
                            'icon' => 'fas fa-ban',
                            'title' => $nonValideReason,
                            'hover_reason' => __('Raison : :reason', ['reason' => $nonValideReason]),
                            'class' => 'aui-btn aui-btn-xs aui-btn-danger-soft',
                            'url' => $nonValideUrl,
                        ];
                    }
                }

                $stackCell = [
                    'type' => 'stack',
                    'title' => $appRow['apprenant_nom'],
                    'badges' => $badges,
                ];
                if ($isMultiProjets) {
                    $stackCell['meta_items'] = [
                        [
                            'kind' => 'task',
                            'icon' => 'fas fa-tasks',
                            'label' => $lcItem['tache_titre'],
                        ],
                        [
                            'kind' => 'project',
                            'icon' => 'fas fa-folder-open',
                            'label' => $lcItem['projet_titre'],
                            'badge' => $lcItem['groupe_nom'] ?? null,
                        ],
                    ];
                }

                $rowEntry = [
                    $stackCell,
                    [
                        'type' => 'actions',
                        'items' => $actions,
                    ],
                ];
                $rows[] = $rowEntry;

                $bucketKey = isset($groupedBuckets[$situationKey]) ? $situationKey : 'other';
                $groupedBuckets[$bucketKey]['rows'][] = $rowEntry;
                $groupedBuckets[$bucketKey]['row_filters'][] = $rowTags;
            }
        }

        if (empty($rows) && empty($liveCodingSummaries)) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune tâche en cours d’encadrement sur ce périmètre.'));
        }

        $totalRowsCount = count($rows);
        $stateGroups = [];
        foreach ($groupDefinitions as $gKey => $gMeta) {
            $bucketRows = $groupedBuckets[$gKey]['rows'] ?? [];
            $groupCount = count($bucketRows);
            if ($groupCount === 0) {
                continue;
            }
            $stateGroups[] = [
                'key' => $gMeta['key'],
                'label' => $gMeta['label'],
                'icon' => $gMeta['icon'],
                'color' => $gMeta['color'],
                'default_open' => (bool) $gMeta['default_open'],
                'count' => $groupCount,
                'pct' => $totalRowsCount > 0 ? (int) round(($groupCount / $totalRowsCount) * 100) : 0,
                'rows' => $bucketRows,
                'row_filters' => $groupedBuckets[$gKey]['row_filters'] ?? [],
            ];
        }

        $indicators = [
            ['label' => __('Tous'), 'value' => count($rows), 'bg' => '#e9ecef', 'color' => '#212529', 'filter_key' => 'all'],
        ];
        if ($situationCounts['live_coding'] > 0) {
            $indicators[] = ['label' => __('Live Coding / Prêt'), 'value' => $situationCounts['live_coding'], 'bg' => '#6f42c1', 'color' => '#ffffff', 'filter_key' => 'live_coding'];
        }
        if ($situationCounts['in_progress'] > 0) {
            $indicators[] = ['label' => __('En cours'), 'value' => $situationCounts['in_progress'], 'bg' => '#007bff', 'color' => '#ffffff', 'filter_key' => 'in_progress'];
        }
        if ($situationCounts['submitted'] > 0) {
            $indicators[] = ['label' => __('À valider'), 'value' => $situationCounts['submitted'], 'bg' => '#17a2b8', 'color' => '#ffffff', 'filter_key' => 'submitted'];
        }
        if ($situationCounts['paused'] > 0) {
            $indicators[] = ['label' => __('En pause (exclus)'), 'value' => $situationCounts['paused'], 'bg' => '#ffc107', 'color' => '#212529', 'filter_key' => 'paused'];
        }
        if ($situationCounts['besoin_aide'] > 0) {
            $indicators[] = ['label' => __("Besoin d'aide"), 'value' => $situationCounts['besoin_aide'], 'bg' => '#fd7e14', 'color' => '#ffffff', 'filter_key' => 'besoin_aide'];
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'columns' => [__('Apprenant & Situation'), __('Actions')],
            'indicators' => $indicators,
            'row_filters' => $rowFilters,
            'rows' => $rows,
            'state_groups' => $stateGroups,
            'live_coding_summaries' => $liveCodingSummaries,
            'body_top_view' => 'PkgWidgets::widget.types._encadrement_summaries',
            'link' => $this->defaultCrudRoute(),
        ]);
    }
}
