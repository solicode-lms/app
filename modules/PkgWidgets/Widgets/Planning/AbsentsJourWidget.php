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
        return 'Liste les apprenants absents sur les séances du jour, regroupés par groupe et créneau (S1/S2/S3).';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Présences du jour où est_present = 0 ou séance clôturée sans confirmation (regroupement Groupe × Séance)';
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
        if ($stats['total_absents'] === 0) {
            if ($openCount > 0) {
                return WidgetDataResult::donneeIncomplete(
                    __(':count séance(s) du jour encore ouverte(s) : aucun absent confirmé pour le moment.', ['count' => $openCount])
                );
            }

            return WidgetDataResult::aucunEnregistrement(__('Aucun absent aujourd\'hui — toutes les séances du jour sont clôturées.'));
        }

        $rows = array_map(static function (array $item): array {
            return [
                $item['groupe_nom'],
                [
                    'type' => 'badge',
                    'value' => $item['code_seance'] . ($item['est_cloturee'] ? '' : ' (Ouverte)'),
                    'bg' => $item['est_cloturee'] ? '#6c757d' : '#ffc107',
                    'color' => $item['est_cloturee'] ? '#ffffff' : '#212529',
                ],
                implode(', ', $item['absents_labels']),
                [
                    'type' => 'badge',
                    'value' => (string) $item['absents_count'],
                    'bg' => '#dc3545',
                    'color' => '#ffffff',
                ],
            ];
        }, $stats['items']);

        $payload = [
            'count' => $stats['total_absents'],
            'columns' => [__('Groupe'), __('Séance'), __('Apprenants absents'), __('Nb')],
            'rows' => $rows,
        ];

        if ($openCount > 0) {
            return WidgetDataResult::donneeIncomplete(
                __(':count séance(s) du jour encore ouverte(s) : décompte des absences partiel.', ['count' => $openCount]),
                $payload
            );
        }

        return WidgetDataResult::disponible($payload);
    }
}
