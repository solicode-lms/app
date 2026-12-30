<?php

namespace Modules\PkgRealisationProjets\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgRealisationProjets\Models\LivrablesRealisation;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\Base\BaseLivrablesRealisationService;

/**
 * Service métier LivrablesRealisation — architecture V3 (Base3Service + V1CompatibilityTrait).
 *
 * @gapp-version V3
 */
class LivrablesRealisationService extends BaseLivrablesRealisationService
{
    protected array $index_with_relations = ['realisationProjet', 'livrable'];

    /**
     * Scopage multi-rôles stateless :
     * - Apprenant : ses propres livrables (`realisationProjet.apprenant.user`).
     * - Formateur : les livrables des projets qu'il encadre (`affectationProjet.projet.formateur.user`).
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        if (!$this->shouldScopeByOwnership()) {
            return $query;
        }

        $user = Auth::user();
        if ($user && $user->hasRole('formateur') && !$user->hasRole('apprenant')) {
            return $query->whereHas('realisationProjet.affectationProjet.projet.formateur', function (Builder $q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        return parent::applyOwnershipScope($query);
    }

    /**
     * Règles métier avant création :
     * - Pré-remplit `titre` depuis le `Livrable` s'il est vide.
     * - Sécurise le mode Apprenant (propriétaire, projet du livrable, visibilité, anti-doublon).
     *
     * @param array<string, mixed> $data
     */
    public function beforeCreateRules(array &$data): void
    {
        $livrable = !empty($data['livrable_id'])
            ? Livrable::query()->find((int) $data['livrable_id'])
            : null;

        if ((!isset($data['titre']) || trim((string) $data['titre']) === '') && $livrable) {
            $data['titre'] = (string) $livrable->titre;
        }

        $user = Auth::user();
        if (!$this->isActingAsApprenantOnly($user)) {
            return;
        }

        $realisationProjetId = (int) ($data['realisation_projet_id'] ?? 0);
        $realisationProjet = RealisationProjet::query()
            ->with(['apprenant', 'affectationProjet'])
            ->find($realisationProjetId);

        if (!$realisationProjet || (int) ($realisationProjet->apprenant?->user_id) !== (int) $user->id) {
            throw new AuthorizationException(__('Vous ne pouvez déposer un livrable que sur vos propres projets.'));
        }

        $this->assertLivrableAllowedForRealisation($livrable, $realisationProjet);

        $exists = LivrablesRealisation::query()
            ->where('realisation_projet_id', $realisationProjet->id)
            ->where('livrable_id', $livrable->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'livrable_id' => __('Ce livrable a déjà été déposé pour ce projet.'),
            ]);
        }
    }

    /**
     * Règles métier avant mise à jour :
     * - Sécurise le mode Apprenant (propriétaire inchangé, projet du livrable, visibilité, anti-doublon).
     *
     * @param array<string, mixed> $data
     */
    public function beforeUpdateRules(array &$data, int $id): void
    {
        $existing = $this->find($id);
        if (!$existing instanceof LivrablesRealisation) {
            throw ValidationException::withMessages([
                'id' => __('Livrable de réalisation introuvable.'),
            ]);
        }

        $user = Auth::user();
        if (!$this->isActingAsApprenantOnly($user)) {
            return;
        }

        $targetRealisationProjetId = (int) ($data['realisation_projet_id'] ?? $existing->realisation_projet_id);
        $realisationProjet = RealisationProjet::query()
            ->with(['apprenant', 'affectationProjet'])
            ->find($targetRealisationProjetId);

        $existingOwnerUserId = $existing->realisationProjet?->apprenant?->user_id;
        if (
            (int) $existingOwnerUserId !== (int) $user->id
            || !$realisationProjet
            || (int) ($realisationProjet->apprenant?->user_id) !== (int) $user->id
        ) {
            throw new AuthorizationException(__('Vous ne pouvez modifier que vos propres livrables.'));
        }

        $targetLivrableId = (int) ($data['livrable_id'] ?? $existing->livrable_id);
        $livrable = Livrable::query()->find($targetLivrableId);

        $this->assertLivrableAllowedForRealisation($livrable, $realisationProjet);

        $duplicate = LivrablesRealisation::query()
            ->where('realisation_projet_id', $realisationProjet->id)
            ->where('livrable_id', $livrable->id)
            ->where('id', '!=', $existing->id)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'livrable_id' => __('Ce livrable a déjà été déposé pour ce projet.'),
            ]);
        }
    }

    protected function assertLivrableAllowedForRealisation(?Livrable $livrable, RealisationProjet $realisationProjet): void
    {
        $expectedProjetId = (int) ($realisationProjet->affectationProjet?->projet_id ?? 0);
        if (!$livrable || (int) $livrable->projet_id !== $expectedProjetId) {
            throw ValidationException::withMessages([
                'livrable_id' => __('Ce livrable n’appartient pas au projet sélectionné.'),
            ]);
        }

        if ((bool) $livrable->is_affichable_seulement_par_formateur) {
            throw ValidationException::withMessages([
                'livrable_id' => __('Ce livrable est réservé au formateur.'),
            ]);
        }
    }

    protected function isActingAsApprenantOnly(mixed $user): bool
    {
        if (!$user instanceof User) {
            return false;
        }

        $activeRoleService = app(ActiveRoleService::class);

        return $activeRoleService->hasActiveUiRole($user, Role::APPRENANT_ROLE)
            && !$activeRoleService->hasActiveUiRole($user, [
                Role::FORMATEUR_ROLE,
                Role::ADMIN_FORMATEUR_ROLE,
                Role::RESPONSABLE_FORMATION_ROLE,
                'root',
            ]);
    }

    /**
     * Sérialise les champs calculés utiles au rendu du lien et du raccourci github.dev en V3.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);

        $data['is_github_link'] = method_exists($item, 'isGithubLink') ? $item->isGithubLink() : false;
        $data['github_dev_url'] = method_exists($item, 'getGithubDevUrl') ? $item->getGithubDevUrl() : null;

        return $data;
    }
}
