<?php

namespace Modules\PkgAbsences\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Services\Base\BaseSeancePlanningService;
use Modules\PkgAbsences\Services\Traits\SeancePlanning\SeancePlanningConfirmTrait;
use Modules\PkgAutorisation\Models\Role;

/**
 * Service métier SeancePlanning — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class SeancePlanningService extends BaseSeancePlanningService
{
    use SeancePlanningConfirmTrait;

    protected ?int $tableRefreshInterval = 3000;
    protected array $booleanFields = ['est_confirmee'];
    protected array $index_with_relations = ['emploiTemps.formateur', 'groupe'];
    protected static bool $suspendAutoSync = false;

    /**
     * Exécute un traitement sans déclencher l'auto-synchronisation de séance à la sauvegarde du planning.
     */
    public function withoutAutoSync(callable $callback): mixed
    {
        $prev = self::$suspendAutoSync;
        self::$suspendAutoSync = true;

        try {
            return $callback();
        } finally {
            self::$suspendAutoSync = $prev;
        }
    }

    /**
     * Cloisonne les séances planifiées pour le rôle formateur de façon stateless (`Base3Service`).
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        if (!$this->shouldScopeByOwnership()) {
            return $query;
        }

        $user = Auth::user();
        if (!$user || $user->hasAnyRole(['root', Role::RESPONSABLE_FORMATION_ROLE, Role::SURVEILLANT_GENERAL_ROLE])) {
            return $query;
        }

        if ($user->hasRole(Role::FORMATEUR_ROLE)) {
            $formateurId = $user->formateur?->id ?? session('formateur_id');

            return $formateurId
                ? $query->whereHas('emploiTemps', fn (Builder $q) => $q->where('formateur_id', (int) $formateurId))
                : $query->whereRaw('1 = 0');
        }

        return parent::applyOwnershipScope($query);
    }

    /**
     * Sérialise jour_semaine en entier + libellés groupe/formateur/emploi et URL de lancement pour ActiveUI.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing(['emploiTemps.formateur', 'groupe']);

        $data = parent::serializeItem($item);
        $data['jour_semaine'] = $item->jour_semaine !== null ? (int) $item->jour_semaine : null;

        return array_merge($data, [
            'emploi_temps_label' => $item->emploiTemps ? (string) $item->emploiTemps : null,
            'groupe_label' => $item->groupe ? ($item->groupe->code ?? (string) $item->groupe) : null,
            'jour_semaine_label' => $item->jour_semaine_label,
            'formateur_label' => $item->emploiTemps?->formateur ? (string) $item->emploiTemps->formateur : null,
            'confirmer_url' => Route::has('seancePlannings.confirmer')
                ? route('seancePlannings.confirmer', ['id' => $item->id])
                : null,
        ]);
    }

    public function beforeCreateRules(array &$data): void
    {
        if (!array_key_exists('est_confirmee', $data)) {
            $data['est_confirmee'] = false;
        }

        $this->verifierGroupePourFormateurConnecte($data['groupe_id'] ?? null);
    }

    public function afterCreateRules(SeancePlanning $seancePlanning): void
    {
        $this->synchroniserSiPlanningConfirmeActif($seancePlanning);
    }

    public function beforeUpdateRules(array &$data, $id): void
    {
        if (array_key_exists('groupe_id', $data)) {
            $this->verifierGroupePourFormateurConnecte($data['groupe_id']);
        }
    }

    public function afterUpdateRules(SeancePlanning $seancePlanning, $id): void
    {
        $this->synchroniserSiPlanningConfirmeActif($seancePlanning);
    }

    private function synchroniserSiPlanningConfirmeActif(SeancePlanning $seancePlanning): void
    {
        if (self::$suspendAutoSync || !$seancePlanning->est_confirmee) {
            return;
        }

        $seancePlanning->loadMissing('emploiTemps');
        $emploiTemp = $seancePlanning->emploiTemps;
        if (!$emploiTemp || !$emploiTemp->est_actif) {
            return;
        }

        if (app(EmploiTempService::class)->estGestionAutomatiqueActive($emploiTemp)) {
            app(SeanceFormationService::class)->synchroniserSeancesAutomatiques(null, null, (int) $emploiTemp->formateur_id);
        }
    }

    private function verifierGroupePourFormateurConnecte($groupeId): void
    {
        $user = Auth::user();
        if (
            !$groupeId
            || !$user
            || $user->hasAnyRole(['root', Role::RESPONSABLE_FORMATION_ROLE])
            || !$user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE])
            || !$user->formateur
        ) {
            return;
        }

        if (!$user->formateur->groupes()->where('groupes.id', (int) $groupeId)->exists()) {
            throw new BlException(__("Ce groupe n'est pas rattaché à votre profil formateur."));
        }
    }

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
