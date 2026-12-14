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
        return 'Affiche en direct l\'état de présence des séances ouvertes (validés vs non validés) et liste les absents définitifs des séances clôturées du jour, par groupe et créneau (S1–S3, S1_V–S2_V).';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Séances ouvertes : Validés (PRESENT + A_VERIFIER) vs Non validés (EN_ATTENTE) ; Séances clôturées : Absents (est_present = 0 ou non confirmé)';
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
            $totalApprenants = (int) ($item['total_apprenants'] ?? 0);
            $validesCount = (int) ($item['valides_count'] ?? 0);
            $aVerifierCount = (int) ($item['a_verifier_count'] ?? 0);
            $nonValidesCount = (int) ($item['non_valides_count'] ?? 0);
            $absentsCount = (int) ($item['absents_count'] ?? 0);
            $seanceId = (int) $item['seance_formation_id'];

            $seanceUrl = $this->safeRoute('seanceFormations.show', ['seanceFormation' => $seanceId]);
            $seanceCell = [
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

            if (!$estCloturee) {
                $sections = [];
                if ($nonValidesCount > 0) {
                    $sections[] = [
                        'badge' => [
                            'type' => 'badge',
                            'value' => __('Non validés : :n', ['n' => $nonValidesCount]),
                            'bg' => '#fd7e14',
                            'color' => '#ffffff',
                        ],
                        'text' => implode(', ', $item['non_valides_labels'] ?? []),
                    ];
                }
                if ($absentsCount > 0) {
                    $sections[] = [
                        'badge' => [
                            'type' => 'badge',
                            'value' => __('Absents : :n', ['n' => $absentsCount]),
                            'bg' => '#dc3545',
                            'color' => '#ffffff',
                        ],
                        'text' => implode(', ', $item['absents_labels'] ?? []),
                    ];
                }

                if ($totalApprenants === 0) {
                    $suiviCell = [
                        'type' => 'stack',
                        'badges' => [
                            ['type' => 'badge', 'value' => __('Aucun apprenant'), 'bg' => '#6c757d', 'color' => '#ffffff'],
                        ],
                    ];
                } elseif (empty($sections)) {
                    $suiviCell = [
                        'type' => 'stack',
                        'badges' => [
                            ['type' => 'badge', 'value' => __('Tous validés (0)'), 'bg' => '#28a745', 'color' => '#ffffff'],
                        ],
                    ];
                } else {
                    $suiviCell = [
                        'type' => 'stack',
                        'sections' => $sections,
                    ];
                }

                $rowClasses[$index] = $nonValidesCount > 0 ? 'table-warning' : '';
            } else {
                $suiviCell = [
                    'type' => 'stack',
                    'sections' => [
                        [
                            'badge' => [
                                'type' => 'badge',
                                'value' => __('Absents : :n', ['n' => $absentsCount]),
                                'bg' => '#dc3545',
                                'color' => '#ffffff',
                            ],
                            'text' => implode(', ', $item['absents_labels'] ?? []),
                        ],
                    ],
                ];
                $rowClasses[$index] = '';
            }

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

            $rows[] = [
                $seanceCell,
                $suiviCell,
                ['type' => 'actions', 'items' => $actions],
            ];
        }

        $payload = [
            'count' => (int) $stats['total_absents'] + (int) ($stats['total_non_valides'] ?? 0),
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
}
