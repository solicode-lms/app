<?php

namespace Modules\PkgAbsences\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Services\Base\BaseSeancePlanningService;
use Modules\PkgAbsences\Services\Traits\SeancePlanning\SeancePlanningConfirmTrait;
use Modules\PkgAutorisation\Models\Role;

/**
 * Classe SeancePlanningService pour gérer les créneaux hebdomadaires planifiés.
 *
 * @uses SeancePlanningConfirmTrait Détection, création à la volée et confirmation du créneau courant
 */
class SeancePlanningService extends BaseSeancePlanningService
{
    use SeancePlanningConfirmTrait;

    protected ?int $tableRefreshInterval = 3000;

    protected array $index_with_relations = ['emploiTemps.formateur', 'groupe'];

    /**
     * Cloisonne les séances planifiées pour le rôle formateur.
     */
    public function allQuery(array $params = [], $query = null): Builder
    {
        $builder = parent::allQuery($params, $query);
        $user = Auth::user();

        if ($user && !$user->hasRole('root') && !$user->hasRole(Role::ADMIN_ROLE) && $user->hasRole(Role::FORMATEUR_ROLE)) {
            $formateurId = $user->formateur?->id ?? session('formateur_id');
            $formateurId
                ? $builder->whereHas('emploiTemps', fn (Builder $q) => $q->where('formateur_id', (int) $formateurId))
                : $builder->whereRaw('1 = 0');
        }

        return $builder;
    }

    /**
     * Valide que le groupe appartient au formateur connecté (hors admin/root) et initialise est_confirmee.
     *
     * @throws BlException
     */
    public function beforeCreateRules(array &$data): void
    {
        if (!array_key_exists('est_confirmee', $data)) {
            $data['est_confirmee'] = false;
        }

        $this->verifierGroupePourFormateurConnecte($data['groupe_id'] ?? null);
    }

    /**
     * Valide que le groupe modifié reste autorisé pour le formateur connecté.
     *
     * @throws BlException
     */
    public function beforeUpdateRules(array &$data, $id): void
    {
        if (array_key_exists('groupe_id', $data)) {
            $this->verifierGroupePourFormateurConnecte($data['groupe_id']);
        }
    }

    private function verifierGroupePourFormateurConnecte($groupeId): void
    {
        $user = Auth::user();
        if (
            !$groupeId
            || !$user
            || $user->hasAnyRole(['root', Role::ADMIN_ROLE])
            || !$user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE])
            || !$user->formateur
        ) {
            return;
        }

        if (!$user->formateur->groupes()->where('groupes.id', (int) $groupeId)->exists()) {
            throw new BlException(__("Ce groupe n'est pas rattaché à votre profil formateur."));
        }
    }

    /**
     * Empêche la suppression d'une séance planning si des séances de formation y sont rattachées.
     *
     * @throws BlException
     */
    public function beforeDeleteRules($seancePlanning): void
    {
        if (!$seancePlanning) {
            return;
        }

        $count = SeanceFormation::query()
            ->where('seance_planning_id', $seancePlanning->id)
            ->count();

        if ($count > 0) {
            throw new BlException(__(
                "Impossible de supprimer cette séance planning : {$count} séance(s) de formation y sont encore rattachée(s). Supprimez d'abord toutes les séances de formation associées."
            ));
        }
    }

    /**
     * Recherche un créneau de planning ou le crée s'il n'existe pas encore.
     */
    public function findOrCreatePlanning(
        int $emploiTempId,
        int $groupeId,
        int $jourSemaine,
        string $codeSeance,
        bool $estConfirmee = false,
        ?string $remarque = null
    ): SeancePlanning {
        $existant = $this->model->newQuery()
            ->where('emploi_temps_id', $emploiTempId)
            ->where('groupe_id', $groupeId)
            ->where('jour_semaine', $jourSemaine)
            ->where('code_seance', $codeSeance)
            ->first();

        if ($existant) {
            if ($estConfirmee && !$existant->est_confirmee) {
                $this->update($existant, ['est_confirmee' => true]);
                $existant->refresh();
            }

            return $existant;
        }

        return $this->create([
            'emploi_temps_id' => $emploiTempId,
            'groupe_id' => $groupeId,
            'jour_semaine' => $jourSemaine,
            'code_seance' => $codeSeance,
            'est_confirmee' => $estConfirmee,
            'remarque' => $remarque,
        ]);
    }
}
