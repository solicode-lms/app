<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Throwable;

/**
 * Classe parente des 9 widgets de recherche (`IND-100` à `IND-108`) en lecture seule et anonymisés.
 */
abstract class AbstractRechercheWidget extends AbstractWidget
{
    abstract public function codeIndicateur(): string;

    abstract protected function detailRouteName(): string;

    /**
     * @return array<string, mixed>
     */
    abstract protected function computeWidgetData(WidgetFilterContext $context, User $user): array;

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::RECHERCHE;
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::CARD;
    }

    public function defaultColorReference(): ?string
    {
        return 'indigo';
    }

    public function defaultColorHex(): string
    {
        return '#6610f2';
    }

    public function defaultRoles(): array
    {
        return [
            Role::CHERCHEUR_ROLE,
        ];
    }

    protected function userCanAccess(User $user, ?Widget $widget = null): bool
    {
        $activeRoleService = app(ActiveRoleService::class);
        if (!$activeRoleService->hasActiveUiRole($user, Role::CHERCHEUR_ROLE)) {
            return false;
        }

        $widgetModel = $widget ?? $this->resolveWidgetModel();
        if ($widgetModel && $widgetModel->exists) {
            $widgetModel->loadMissing('roles:id,name');
            $dbRoles = $widgetModel->roles->pluck('name')->all();

            return in_array(Role::CHERCHEUR_ROLE, $dbRoles, true);
        }

        return true;
    }

    public function defaultDetailRoute(User $user, ?WidgetFilterContext $context = null): ?string
    {
        $params = $context ? $context->toQueryParams('chercheur') : ['from' => 'chercheur'];

        return $this->safeRoute($this->detailRouteName(), $params);
    }

    public function getData(
        User $user,
        ?WidgetUtilisateur $preference = null
    ): WidgetDataResult {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $effectiveContext = $this->resolveFilterContext($user);

        try {
            $computed = $this->computeWidgetData($effectiveContext, $user);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        $etat = (string) ($computed['etat'] ?? 'DISPONIBLE');
        $messageEtat = (string) ($computed['message_etat'] ?? '');
        $payload = is_array($computed['payload'] ?? null) ? $computed['payload'] : [];

        if ($effectiveContext->isAnonymized) {
            $payload = $this->anonymizePayload($payload);
        }

        if ($etat === 'AUCUN_ENREGISTREMENT') {
            return WidgetDataResult::aucunEnregistrement($messageEtat, $payload);
        }

        if ($etat === 'NON_CALCULABLE') {
            return WidgetDataResult::nonCalculable(
                $messageEtat !== '' ? $messageEtat : __('Données insuffisantes pour calculer cet indicateur.')
            );
        }

        if ($etat === 'DONNEE_INCOMPLETE') {
            return WidgetDataResult::donneeIncomplete($messageEtat, $payload);
        }

        return WidgetDataResult::disponible($payload);
    }

    /**
     * Supprime ou masque toute clé potentiellement nominative quand l'utilisateur est `chercheur`.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function anonymizePayload(array $payload): array
    {
        $forbiddenKeys = [
            'apprenant_nom',
            'apprenant_prenom',
            'nom_complet',
            'nom',
            'prenom',
            'email',
            'matricule',
            'avatar',
            'profile_image',
        ];

        $cleaner = function (mixed $node) use (&$cleaner, $forbiddenKeys): mixed {
            if (!is_array($node)) {
                return $node;
            }

            $out = [];
            foreach ($node as $key => $value) {
                if (is_string($key) && in_array($key, $forbiddenKeys, true)) {
                    continue;
                }
                $out[$key] = $cleaner($value);
            }

            return $out;
        };

        return $cleaner($payload);
    }

    /**
     * Convertit le `WidgetFilterContext` en tableau de filtres consommable par les `*Widget*Trait`.
     *
     * @return array<string, mixed>
     */
    protected function scopeFromContext(WidgetFilterContext $context): array
    {
        return array_filter([
            'filiere_id' => $context->filiereId,
            'groupe_id' => $context->groupeId,
            'groupe_ids' => $context->resolvedGroupeIds,
            'projet_id' => $context->projetId,
            'projet_ids' => $context->resolvedProjetIds,
        ], static fn ($value) => $value !== null && $value !== []);
    }
}
