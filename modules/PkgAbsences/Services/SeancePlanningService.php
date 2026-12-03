<?php

namespace Modules\PkgAbsences\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Services\Base\BaseSeancePlanningService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Classe SeancePlanningService pour gérer les créneaux hebdomadaires planifiés.
 */
class SeancePlanningService extends BaseSeancePlanningService
{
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
     * Recherche un créneau de planning ou le crée s'il n'existe pas encore.
     */
    public function findOrCreatePlanning(
        int $emploiTempId,
        int $groupeId,
        int $jourSemaine,
        string $codeSeance,
        bool $estConfirmee = false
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
        ]);
    }

    /**
     * Retourne les séances planifiées du formateur correspondant au jour et au créneau actif
     * qui n'ont pas encore été lancées en SeanceFormation à cette date.
     */
    public function getPlanningsAConfirmerPourFormateur(
        int $formateurId,
        ?Carbon $now = null,
        ?string $forceCodeSeance = null
    ): Collection {
        $now = $now ? $now->copy() : Carbon::now();
        $codeSeance = $forceCodeSeance;

        if ($codeSeance === null) {
            $seanceCourante = app(SeanceService::class)->getCurrentSeance($now);
            if ($seanceCourante === null) {
                return new Collection();
            }
            $codeSeance = $seanceCourante['id'];
        }

        app(EmploiTempService::class)->ensureEmploiTempPourFormateurEtDate($formateurId, $now);

        $dateStr = $now->toDateString();

        return $this->model->newQuery()
            ->with(['emploiTemps.formateur', 'groupe'])
            ->whereHas('emploiTemps', function ($query) use ($formateurId, $dateStr) {
                $query->where('formateur_id', $formateurId)
                    ->where('est_actif', true)
                    ->whereDate('date_debut', '<=', $dateStr)
                    ->whereDate('date_fin', '>=', $dateStr);
            })
            ->where('jour_semaine', $now->dayOfWeekIso)
            ->where('code_seance', $codeSeance)
            ->whereDoesntHave('seanceFormations', function ($query) use ($dateStr) {
                $query->whereDate('date_seance', $dateStr);
            })
            ->orderBy('groupe_id')
            ->get();
    }

    /**
     * Confirme une séance planning et lance la SeanceFormation correspondante.
     *
     * @throws BlException
     */
    public function confirmerEtCreerSeanceFormation(
        int $seancePlanningId,
        ?string $dateSeance = null,
        ?string $remarque = null
    ): SeanceFormation {
        $planning = $this->find($seancePlanningId);
        if (!$planning) {
            throw new BlException(__("Séance planning introuvable."));
        }

        if (!$planning->est_confirmee) {
            $this->update($planning, ['est_confirmee' => true]);
        }

        return app(SeanceFormationService::class)->create([
            'seance_planning_id' => $planning->id,
            'date_seance' => $dateSeance ?? Carbon::now()->toDateString(),
            'remarque' => $remarque,
            'est_cloturee' => false,
        ]);
    }
}
