<?php

namespace Modules\PkgSessions\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgSessions\App\Enums\WorkflowValidationCibleEnum;
use Modules\PkgSessions\App\Enums\WorkflowValidationStatutPropositionEnum;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgSessions\Services\Base\BaseWorkflowValidationSessionService;

/**
 * Service métier WorkflowValidationSession — gestion dynamique des étapes de validation
 * et des propositions soumises par les formateurs.
 *
 * @gapp-version V3
 */
class WorkflowValidationSessionService extends BaseWorkflowValidationSessionService
{
    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();

        $this->fieldsFilterable[] = [
            'label' => __('Cible'),
            'field' => 'cible',
            'type' => 'Select',
            'placeholder' => __('Toutes cibles'),
            'options' => WorkflowValidationCibleEnum::options(),
        ];

        $this->fieldsFilterable[] = [
            'label' => __('Statut'),
            'field' => 'statut_proposition',
            'type' => 'Select',
            'placeholder' => __('Tous statuts'),
            'options' => WorkflowValidationStatutPropositionEnum::options(),
        ];
    }

    /**
     * Indique si l'utilisateur peut administrer le workflow (Admin-Formateur, Responsable, Root).
     */
    public function userCanManageWorkflow(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->hasAnyRole([
            Role::ADMIN_FORMATEUR_ROLE,
            Role::RESPONSABLE_FORMATION_ROLE,
            'root',
        ]);
    }

    /**
     * Indique si l'utilisateur est autorisé à exécuter une étape de validation donnée.
     */
    public function userCanExecuteStep(?User $user, WorkflowValidationSession $step): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->hasRole('root')) {
            return true;
        }

        $rawRoles = array_filter(array_map(
            static fn ($r) => strtolower(trim((string) $r)),
            explode(',', (string) $step->roles_autorises)
        ));

        if (empty($rawRoles)) {
            return $this->userCanManageWorkflow($user);
        }

        $expanded = [];
        foreach ($rawRoles as $roleName) {
            $expanded[] = $roleName;
            if ($roleName === 'admin') {
                $expanded[] = Role::RESPONSABLE_FORMATION_ROLE;
            }
        }

        return $user->hasAnyRole(array_values(array_unique($expanded)));
    }

    /**
     * Retourne toutes les étapes actives du workflow triées par ordre croissant.
     *
     * @return Collection<int, WorkflowValidationSession>
     */
    public function getActiveSteps(): Collection
    {
        return WorkflowValidationSession::query()
            ->where('is_active', true)
            ->where('statut_proposition', WorkflowValidationStatutPropositionEnum::ACTIVE->value)
            ->orderBy('ordre')
            ->orderBy('id')
            ->get();
    }

    /**
     * Retourne l'étape minimale obligatoire pour l'affectation (V1 par défaut).
     */
    public function getMandatoryStep(?Collection $activeSteps = null): ?WorkflowValidationSession
    {
        $steps = $activeSteps ?? $this->getActiveSteps();

        return $steps->firstWhere('is_obligatoire_affectation', true)
            ?? $steps->firstWhere('code', 'V1')
            ?? $steps->first();
    }

    /**
     * Permet à un Formateur de proposer une nouvelle étape de validation (`proposee`, `is_active = false`).
     *
     * @param  array<string, mixed>  $data
     * @throws BlException
     */
    public function proposeStep(array $data, User $user): WorkflowValidationSession
    {
        if (!$user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'])) {
            throw new BlException(__('Vous n’êtes pas autorisé à proposer une étape de validation.'));
        }

        $titre = trim((string) ($data['titre'] ?? ''));
        if ($titre === '') {
            throw new BlException(__('Le titre de l’étape proposée est obligatoire.'));
        }

        $cible = trim((string) ($data['cible'] ?? WorkflowValidationCibleEnum::CHAPITRE->value));
        if (!WorkflowValidationCibleEnum::tryFrom($cible)) {
            $cible = WorkflowValidationCibleEnum::CHAPITRE->value;
        }

        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        if ($code === '') {
            $nextNumber = (int) WorkflowValidationSession::query()->max('id') + 1;
            $code = 'V' . $nextNumber;
            while (WorkflowValidationSession::query()->where('code', $code)->exists()) {
                $nextNumber++;
                $code = 'V' . $nextNumber;
            }
        }

        $nextOrdre = ((int) WorkflowValidationSession::query()->max('ordre')) + 1;

        return $this->create([
            'code' => $code,
            'titre' => $titre,
            'ordre' => (int) ($data['ordre'] ?? $nextOrdre),
            'cible' => $cible,
            'roles_autorises' => trim((string) ($data['roles_autorises'] ?? 'formateur,admin-formateur,root')) ?: 'formateur,admin-formateur,root',
            'is_obligatoire_affectation' => false,
            'statut_proposition' => WorkflowValidationStatutPropositionEnum::PROPOSEE->value,
            'is_active' => false,
            'propose_par_user_id' => $user->id,
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'reference' => 'WVS-' . $code . '-' . strtoupper(Str::random(4)),
        ]);
    }

    /**
     * Valide et active une étape proposée (réservé Admin-Formateur / Responsable / Root).
     *
     * @throws BlException
     */
    public function activateStep(WorkflowValidationSession $step, User $user): WorkflowValidationSession
    {
        if (!$this->userCanManageWorkflow($user)) {
            throw new BlException(__('Seul l’Admin-Formateur peut activer une étape de validation.'));
        }

        $step->update([
            'statut_proposition' => WorkflowValidationStatutPropositionEnum::ACTIVE->value,
            'is_active' => true,
        ]);

        return $step->fresh();
    }

    /**
     * Règles métier avant création.
     *
     * @throws BlException
     */
    public function beforeCreateRules(array &$data)
    {
        $data['code'] = strtoupper(trim((string) ($data['code'] ?? '')));
        if ($data['code'] === '') {
            throw new BlException(__('Le code de l’étape de validation est obligatoire.'));
        }

        $cible = trim((string) ($data['cible'] ?? WorkflowValidationCibleEnum::CHAPITRE->value));
        if (!WorkflowValidationCibleEnum::tryFrom($cible)) {
            throw new BlException(__('La cible doit être « session » ou « chapitre ».'));
        }
        $data['cible'] = $cible;

        if (empty($data['reference'])) {
            $data['reference'] = 'WVS-' . $data['code'] . '-' . strtoupper(Str::random(4));
        }

        $user = Auth::user();
        if ($user && !$this->userCanManageWorkflow($user)) {
            $data['statut_proposition'] = WorkflowValidationStatutPropositionEnum::PROPOSEE->value;
            $data['is_active'] = false;
            $data['is_obligatoire_affectation'] = false;
            $data['propose_par_user_id'] = $user->id;
        } else {
            $data['statut_proposition'] = $data['statut_proposition'] ?? WorkflowValidationStatutPropositionEnum::ACTIVE->value;
            if (!isset($data['is_active'])) {
                $data['is_active'] = $data['statut_proposition'] === WorkflowValidationStatutPropositionEnum::ACTIVE->value;
            }
        }
    }

    /**
     * Règles métier avant mise à jour.
     *
     * @throws BlException
     */
    public function beforeUpdateRules(array &$data, $id = null)
    {
        $existing = $id ? WorkflowValidationSession::find($id) : null;
        if (!$existing) {
            return;
        }

        $user = Auth::user();
        if ($user && !$this->userCanManageWorkflow($user)) {
            if ($existing->statut_proposition !== WorkflowValidationStatutPropositionEnum::PROPOSEE->value || (int) $existing->propose_par_user_id !== (int) $user->id) {
                throw new BlException(__('Seul l’Admin-Formateur peut modifier une étape active ou validée.'));
            }
            $data['statut_proposition'] = WorkflowValidationStatutPropositionEnum::PROPOSEE->value;
            $data['is_active'] = false;
            $data['is_obligatoire_affectation'] = false;
        }

        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim((string) $data['code']));
        }

        if (isset($data['cible']) && !WorkflowValidationCibleEnum::tryFrom((string) $data['cible'])) {
            throw new BlException(__('La cible doit être « session » ou « chapitre ».'));
        }

        $nextActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : (bool) $existing->is_active;
        $nextMandatory = array_key_exists('is_obligatoire_affectation', $data)
            ? (bool) $data['is_obligatoire_affectation']
            : (bool) $existing->is_obligatoire_affectation;

        if ($existing->is_obligatoire_affectation && (!$nextActive || !$nextMandatory)) {
            $otherMandatoryExists = WorkflowValidationSession::query()
                ->where('id', '!=', $existing->id)
                ->where('is_active', true)
                ->where('is_obligatoire_affectation', true)
                ->exists();
            if (!$otherMandatoryExists) {
                throw new BlException(__('Impossible de désactiver l’unique étape obligatoire pour l’affectation (V1).'));
            }
        }
    }

    /**
     * Protège l'étape obligatoire (V1) et toute étape déjà utilisée dans l'historique.
     *
     * @throws BlException
     */
    public function beforeDeleteRules($item)
    {
        $user = Auth::user();
        if ($user && !$this->userCanManageWorkflow($user)) {
            throw new BlException(__('Seul l’Admin-Formateur peut supprimer une étape de validation.'));
        }

        if ($item->is_obligatoire_affectation) {
            throw new BlException(__('Impossible de supprimer l’étape obligatoire pour l’affectation (V1).'));
        }

        $hasHistory = $item->sessionValidations()->exists() || $item->chapitreValidations()->exists();
        if ($hasHistory) {
            throw new BlException(__('Cette étape possède déjà des validations enregistrées : archivez-la au lieu de la supprimer.'));
        }
    }
}
