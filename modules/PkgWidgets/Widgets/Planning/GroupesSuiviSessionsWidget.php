<?php

namespace Modules\PkgWidgets\Widgets\Planning;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgSessions\App\Enums\WorkflowValidationCibleEnum;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Services\GroupeSessionSuiviService;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Widget Suivi Groupes & Sessions : affiche pour chaque Groupe le Projet en cours
 * (strictement issu d'AffectationProjet lié à une SessionFormation), la Session suivante,
 * l'avancement des étapes dynamiques (V1, V2, V3...) et les actions directes.
 */
class GroupesSuiviSessionsWidget extends AbstractWidget
{
    public function defaultName(): string
    {
        return 'Suivi Groupes & Sessions';
    }

    public function defaultLabel(): string
    {
        return 'Projet en cours, Session suivante & Validations (V1/V2/V3)';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Suit pour chaque groupe le projet en cours issu d’une session de formation, la session suivante, les validations restantes (V1 globale, V2 lecture et V3 réalisation tuto par tuto) ainsi que les discussions inter-formateurs.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Dernière AffectationProjet (session_formation_id != null) par Groupe -> SessionFormation suivante -> WorkflowValidationSession actif';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-route';
    }

    public function defaultColorHex(): string
    {
        return '#4f46e5';
    }

    public function defaultColorReference(): ?string
    {
        return 'indigo';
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
        return $this->safeRoute('sessionFormations.index');
    }

    public function defaultOrder(): int
    {
        return 3;
    }

    public function defaultRoles(): array
    {
        return [
            Role::ADMIN_FORMATEUR_ROLE,
            Role::FORMATEUR_ROLE,
            Role::RESPONSABLE_FORMATION_ROLE,
            'root',
        ];
    }

    public function getData(User $user, ?WidgetUtilisateur $preference = null, ?WidgetFilterContext $context = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        try {
            $data = app(GroupeSessionSuiviService::class)->getGroupesSuiviData($user);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $filterCtx = $this->activeFilterContext($context);
        $suiviRows = $data['rows'] ?? [];
        if ($filterCtx) {
            if (!empty($filterCtx->filiereId)) {
                $suiviRows = array_values(array_filter(
                    $suiviRows,
                    static fn (array $r): bool => (int) ($r['groupe']['filiere_id'] ?? 0) === (int) $filterCtx->filiereId
                ));
            }
            if (!empty($filterCtx->groupeId)) {
                $suiviRows = array_values(array_filter(
                    $suiviRows,
                    static fn (array $r): bool => (int) ($r['groupe']['id'] ?? 0) === (int) $filterCtx->groupeId
                ));
            }
        }

        $pilotage = $data['pilotage'] ?? [];
        $activeSteps = $data['active_steps'] ?? [];
        $requiredStepCode = (string) ($data['required_step_code'] ?? 'V1');
        $isGlobalViewer = (bool) ($data['is_global_viewer'] ?? false);

        $indicators = $this->buildIndicators($suiviRows, $pilotage, $isGlobalViewer);

        $setSeuilUrl = $this->safeAuthorizedRoute($user, 'sessionFormations.setSeuilValidation');
        $proposeStepUrl = $this->safeAuthorizedRoute($user, 'workflowValidationSessions.proposer');
        $workflowCrudUrl = $this->safeAuthorizedRoute($user, 'workflowValidationSessions.index');
        $defaultLink = $this->safeAuthorizedRoute($user, 'sessionFormations.index');

        if (empty($suiviRows)) {
            return WidgetDataResult::aucunEnregistrement(__('Aucun groupe actif trouvé sur ce périmètre.'), [
                'indicators' => $indicators,
                'body_top_view' => 'PkgWidgets::widget.types._groupes_suivi_sessions_header',
                'suivi_meta' => [
                    'required_step_code' => $requiredStepCode,
                    'active_steps' => $activeSteps,
                    'is_global_viewer' => $isGlobalViewer,
                    'propositions_en_attente_count' => (int) ($pilotage['propositions_en_attente_count'] ?? 0),
                    'discussions_ouvertes_total' => (int) ($pilotage['discussions_ouvertes_total'] ?? 0),
                    'set_seuil_url' => $setSeuilUrl,
                    'propose_step_url' => $proposeStepUrl,
                    'workflow_crud_url' => $workflowCrudUrl,
                ],
                'link' => $defaultLink,
            ]);
        }

        $rows = [];
        $rowFilters = [];
        foreach ($suiviRows as $entry) {
            [$row, $filters] = $this->formatGroupeRow($user, $entry, $activeSteps, $requiredStepCode);
            $rows[] = $row;
            $rowFilters[] = $filters;
        }

        return WidgetDataResult::disponible([
            'count' => count($rows),
            'columns' => [__('Groupe & Parcours'), __('Actions')],
            'rows' => $rows,
            'row_filters' => $rowFilters,
            'indicators' => $indicators,
            'body_top_view' => 'PkgWidgets::widget.types._groupes_suivi_sessions_header',
            'suivi_meta' => [
                'required_step_code' => $requiredStepCode,
                'active_steps' => $activeSteps,
                'is_global_viewer' => $isGlobalViewer,
                'propositions_en_attente_count' => (int) ($pilotage['propositions_en_attente_count'] ?? 0),
                'discussions_ouvertes_total' => (int) ($pilotage['discussions_ouvertes_total'] ?? 0),
                'set_seuil_url' => $setSeuilUrl,
                'propose_step_url' => $proposeStepUrl,
                'workflow_crud_url' => $workflowCrudUrl,
            ],
            'link' => $defaultLink,
        ]);
    }

    /**
     * Construit les pilules d'indicateurs cliquables (Validations restantes + Discussions + Propositions).
     *
     * @param  array<int, array<string, mixed>>  $suiviRows
     * @param  array<string, mixed>  $pilotage
     * @return array<int, array<string, mixed>>
     */
    protected function buildIndicators(array $suiviRows, array $pilotage, bool $isGlobalViewer): array
    {
        $indicators = [
            [
                'label' => __('Groupes'),
                'value' => count($suiviRows),
                'bg' => 'secondary',
                'filter_key' => 'all',
            ],
        ];

        $blockedCount = 0;
        $readyCount = 0;
        foreach ($suiviRows as $r) {
            $summary = $r['validation_summary'] ?? null;
            if (!$summary) {
                continue;
            }
            if (!empty($summary['peut_affecter_session'])) {
                $readyCount++;
            } else {
                $blockedCount++;
            }
        }

        $indicators[] = [
            'label' => __('Prêtes'),
            'value' => $readyCount,
            'bg' => 'success',
            'filter_key' => 'ready',
        ];

        if ($blockedCount > 0) {
            $indicators[] = [
                'label' => __('En attente'),
                'value' => $blockedCount,
                'bg' => 'warning',
                'filter_key' => 'blocked',
            ];
        }

        foreach (($pilotage['remaining_by_step'] ?? []) as $stepMetric) {
            $code = (string) ($stepMetric['code'] ?? '');
            $cible = (string) ($stepMetric['cible'] ?? '');
            $remaining = $cible === WorkflowValidationCibleEnum::CHAPITRE->value
                ? (int) ($stepMetric['chapitres_remaining'] ?? 0)
                : (int) ($stepMetric['sessions_remaining'] ?? 0);

            if (!$isGlobalViewer && empty($stepMetric['can_execute'])) {
                continue;
            }

            $indicators[] = [
                'label' => $cible === WorkflowValidationCibleEnum::CHAPITRE->value
                    ? __(':code tutos restants', ['code' => $code])
                    : __(':code restantes', ['code' => $code]),
                'value' => $remaining,
                'bg' => $remaining > 0 ? 'orange' : 'success',
                'filter_key' => 'missing_' . strtolower($code),
            ];
        }

        $openDiscs = (int) ($pilotage['discussions_ouvertes_total'] ?? 0);
        if ($openDiscs > 0) {
            $indicators[] = [
                'label' => __('Discussions'),
                'value' => $openDiscs,
                'bg' => 'info',
                'filter_key' => 'has_discussions',
            ];
        }

        return $indicators;
    }

    /**
     * Formate une ligne Groupe en 2 colonnes C.A.D.R.E. (Groupe & Parcours | Actions).
     *
     * @param  array<string, mixed>  $entry
     * @param  array<int, array<string, mixed>>  $activeSteps
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, string>}
     */
    protected function formatGroupeRow(User $user, array $entry, array $activeSteps, string $requiredStepCode): array
    {
        $groupe = $entry['groupe'];
        $projetEnCours = $entry['projet_en_cours'];
        $sessionEnCours = $entry['session_en_cours'];
        $sessionSuivante = $entry['session_suivante'];
        $projetSuivant = $entry['projet_suivant'];
        $summary = $entry['validation_summary'];

        $filters = [];
        $badges = [];
        $metaItems = [];

        if ($projetEnCours) {
            $enCoursLabel = ($sessionEnCours ? $sessionEnCours['code'] . ' · ' : '') . $projetEnCours['titre'];
            $metaItems[] = [
                'kind' => 'task',
                'prefix' => __('En cours'),
                'icon' => 'fas fa-play-circle',
                'label' => $enCoursLabel,
            ];
        } else {
            $metaItems[] = [
                'kind' => 'meta',
                'icon' => 'fas fa-hourglass-start',
                'label' => __('Aucune session affectée pour le moment'),
            ];
        }

        if ($sessionSuivante) {
            $metaItems[] = [
                'kind' => 'task',
                'prefix' => __('Suivante'),
                'icon' => 'fas fa-forward',
                'label' => $sessionSuivante['code'] . ' — ' . $sessionSuivante['titre'],
            ];
        } else {
            $metaItems[] = [
                'kind' => 'meta',
                'icon' => 'fas fa-flag-checkered',
                'label' => __('Fin de parcours (aucune session suivante)'),
            ];
        }

        $actionItems = [];

        if ($sessionSuivante && $summary) {
            $canAssign = !empty($summary['peut_affecter_session']);
            $filters[] = $canAssign ? 'ready' : 'blocked';

            $badges[] = [
                'type' => 'badge',
                'value' => $canAssign
                    ? __('Prête (:seuil)', ['seuil' => $requiredStepCode])
                    : __('Bloquée (:seuil)', ['seuil' => $requiredStepCode]),
                'bg' => $canAssign ? 'success' : 'warning',
            ];

            foreach ($activeSteps as $step) {
                $code = $step['code'];
                $st = $summary['steps'][$code] ?? null;
                if (!$st) {
                    continue;
                }

                $isDone = !empty($st['is_validated']);
                if (!$isDone) {
                    $filters[] = 'missing_' . strtolower($code);
                }

                if ($step['cible'] === WorkflowValidationCibleEnum::CHAPITRE->value) {
                    $label = sprintf('%s %d/%d', $code, (int) $st['validated_chapitres_count'], (int) $st['total_chapitres_count']);
                } else {
                    $label = $isDone ? ($code . ' ✓') : ($code . ' ⏳');
                }

                $badges[] = [
                    'type' => 'badge',
                    'value' => $label,
                    'bg' => $isDone ? 'success' : ($step['is_obligatoire_affectation'] ? 'danger' : 'secondary'),
                ];
            }

            // Bouton direct Valider V1 (uniquement si autorisé et pas encore validée)
            foreach ($activeSteps as $step) {
                if ($step['cible'] !== WorkflowValidationCibleEnum::SESSION->value) {
                    continue;
                }
                $st = $summary['steps'][$step['code']] ?? null;
                if ($st && !$st['is_validated'] && !empty($st['can_execute'])) {
                    $toggleUrl = $this->safeAuthorizedRoute(
                        $user,
                        'sessionFormations.toggleSessionValidation',
                        ['sessionFormation' => $sessionSuivante['id']],
                        ['step_can_execute' => true]
                    );
                    if ($toggleUrl) {
                        $actionItems[] = [
                            'type' => 'action',
                            'label' => __('Valider :code', ['code' => $step['code']]),
                            'icon' => 'fas fa-check',
                            'class' => 'aui-btn aui-btn-xs aui-btn-primary',
                            'url' => $toggleUrl,
                            'method' => 'POST',
                            'payload' => [
                                'workflow_validation_session_id' => $step['id'],
                                'validated' => true,
                            ],
                        ];
                    }
                }
            }

            // Bouton Validation tuto par tuto (V2 / V3)
            $tutosUrl = $this->safeAuthorizedRoute($user, 'sessionFormations.tutorielsValidation', [
                'sessionFormation' => $sessionSuivante['id'],
            ]);
            if ($tutosUrl) {
                $actionItems[] = [
                    'type' => 'link',
                    'label' => __('Tutos'),
                    'icon' => 'fas fa-check-double',
                    'class' => 'aui-btn aui-btn-xs aui-btn-soft',
                    'url' => $tutosUrl,
                    'title' => __('Valider V1 / Tutoriels (V2, V3)'),
                ];
            }

            // Bouton Discussion WhatsApp temps réel sur la Session suivante
            $openDiscussions = (int) ($summary['discussions_open_count'] ?? 0);
            if ($openDiscussions > 0) {
                $filters[] = 'has_discussions';
            }
            if ($this->canAccessRoute($user, 'discussions.workspace')) {
                $actionItems[] = [
                    'type' => 'event',
                    'event' => 'gapp:open-discussions',
                    'label' => $openDiscussions > 0 ? (string) $openDiscussions : '',
                    'icon' => 'fas fa-comments',
                    'class' => $openDiscussions > 0 ? 'aui-btn aui-btn-xs aui-btn-info-soft' : 'aui-btn aui-btn-xs aui-btn-ghost',
                    'title' => __('Discussions sur la session :code', ['code' => $sessionSuivante['code']]),
                    'detail' => [
                        'channel' => 'dashboard-discussions',
                        'context_type' => SessionFormation::class,
                        'context_id' => $sessionSuivante['id'],
                        'discussable_type' => SessionFormation::class,
                        'discussable_id' => $sessionSuivante['id'],
                        'title' => $sessionSuivante['code'] . ' — ' . $sessionSuivante['titre'],
                    ],
                ];
            }

            // Bouton Affecter Session si prête et si l'utilisateur peut créer une affectation/projet
            if ($canAssign) {
                $affecterUrl = $projetSuivant
                    ? ($this->canAccessRoute($user, 'affectationProjets.create')
                        ? $this->safeAuthorizedRoute($user, 'affectationProjets.index', ['projet_id' => $projetSuivant['id'], 'groupe_id' => $groupe['id']])
                        : null)
                    : ($this->canAccessRoute($user, 'projets.create')
                        ? $this->safeAuthorizedRoute($user, 'projets.index', ['session_formation_id' => $sessionSuivante['id'], 'groupe_id' => $groupe['id']])
                        : null);
                if ($affecterUrl) {
                    $actionItems[] = [
                        'type' => 'link',
                        'label' => __('Affecter'),
                        'icon' => 'fas fa-rocket',
                        'class' => 'aui-btn aui-btn-xs aui-btn-success-soft',
                        'url' => $affecterUrl,
                        'title' => __('Affecter la session au groupe :g', ['g' => $groupe['code']]),
                    ];
                }
            }
        }

        $subtitle = null;
        if ($projetSuivant) {
            $subtitle = __('Projet suivant prêt : :p', ['p' => $projetSuivant['titre']]);
        }

        $row = [
            [
                'type' => 'stack',
                'title' => trim($groupe['code'] . ($groupe['filiere_nom'] ? ' — ' . $groupe['filiere_nom'] : '')),
                'badges' => $badges,
                'meta_items' => $metaItems,
                'subtitle' => $subtitle,
            ],
            [
                'type' => 'actions',
                'items' => $actionItems,
            ],
        ];

        return [$row, array_values(array_unique($filters))];
    }
}
