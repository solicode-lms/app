<?php

namespace Modules\PkgAbsences\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\Base\BaseSeanceFormationService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Classe SeanceFormationService pour gérer les séances de formation et la génération automatique des présences.
 */
class SeanceFormationService extends BaseSeanceFormationService
{
    protected array $index_with_relations = ['seancePlanning.groupe', 'seancePlanning.emploiTemps.formateur'];
    protected ?bool $pendingForcerConfirmationCreate = null;
    protected array $pendingForcerConfirmationUpdate = [];

    /**
     * Cloisonne les séances de formation pour le rôle formateur.
     */
    public function allQuery(array $params = [], $query = null): Builder
    {
        $builder = parent::allQuery($params, $query);
        $user = Auth::user();

        if ($user && !$user->hasRole('root') && !$user->hasRole(Role::ADMIN_ROLE) && $user->hasRole(Role::FORMATEUR_ROLE)) {
            $formateurId = $user->formateur?->id ?? session('formateur_id');
            $formateurId
                ? $builder->whereHas('seancePlanning.emploiTemps', fn (Builder $q) => $q->where('formateur_id', (int) $formateurId))
                : $builder->whereRaw('1 = 0');
        }

        return $builder;
    }

    /**
     * Pré-remplit la date du jour et l'état non clôturé dans les formulaires dynamiques.
     */
    public function dataCalcul($data)
    {
        $seanceFormation = parent::dataCalcul($data);

        if (empty($seanceFormation->id)) {
            if (empty($seanceFormation->date_seance)) {
                $seanceFormation->date_seance = Carbon::now()->toDateString();
            }
            if ($seanceFormation->est_cloturee === null) {
                $seanceFormation->est_cloturee = false;
            }
        }

        return $seanceFormation;
    }

    /**
     * Résout ou crée automatiquement la SeancePlanning (et l'EmploiTemp si absent)
     * lorsqu'une SeanceFormation est créée manuellement, puis empêche les doublons.
     *
     * @throws BlException
     */
    public function beforeCreateRules(array &$data): void
    {
        $this->pendingForcerConfirmationCreate = array_key_exists('forcer_confirmation_apprenant', $data)
            ? (bool) $data['forcer_confirmation_apprenant']
            : null;

        $dateSeance = !empty($data['date_seance'])
            ? Carbon::parse($data['date_seance'])->startOfDay()
            : Carbon::now()->startOfDay();
        $data['date_seance'] = $dateSeance->toDateString();

        if (empty($data['seance_planning_id'])) {
            $groupeId = $data['groupe_id'] ?? null;
            $seanceService = app(SeanceService::class);
            $codeSeance = $data['code_seance'] ?? $seanceService->getLastOrCurrentSeance()['id'];
            $formateurId = $data['formateur_id'] ?? session('formateur_id') ?? Auth::user()?->formateur?->id;

            if (empty($groupeId) || empty($formateurId)) {
                throw new BlException(__("Le groupe et le formateur sont obligatoires pour créer automatiquement la séance planning."));
            }

            $codesValides = array_column($seanceService->getSeances(), 'id');
            if (!in_array($codeSeance, $codesValides, true)) {
                throw new BlException(__("Code de séance invalide : {$codeSeance}."));
            }

            $emploiTemp = app(EmploiTempService::class)
                ->ensureEmploiTempPourFormateurEtDate((int) $formateurId, $dateSeance);

            $planning = app(SeancePlanningService::class)->findOrCreatePlanning(
                $emploiTemp->id,
                (int) $groupeId,
                $dateSeance->dayOfWeekIso,
                $codeSeance,
                true
            );

            $data['seance_planning_id'] = $planning->id;
        }

        $dejaExistante = $this->model->newQuery()
            ->where('seance_planning_id', $data['seance_planning_id'])
            ->whereDate('date_seance', $data['date_seance'])
            ->exists();

        if ($dejaExistante) {
            throw new BlException(__("Une séance de formation existe déjà pour ce créneau à cette date."));
        }

        if (!array_key_exists('est_cloturee', $data)) {
            $data['est_cloturee'] = false;
        }
    }

    /**
     * Confirme la séance planning associée et initialise automatiquement les lignes de présence.
     */
    public function afterCreateRules(SeanceFormation $seanceFormation): void
    {
        if (
            $this->pendingForcerConfirmationCreate !== null
            && Schema::hasColumn('seance_formations', 'forcer_confirmation_apprenant')
        ) {
            $seanceFormation->forceFill([
                'forcer_confirmation_apprenant' => $this->pendingForcerConfirmationCreate,
            ])->save();
            $seanceFormation->refresh();
        }
        $this->pendingForcerConfirmationCreate = null;

        $planningService = app(SeancePlanningService::class);
        $planning = $planningService->find((int) $seanceFormation->seance_planning_id);

        if ($planning && !$planning->est_confirmee) {
            $planningService->update($planning, ['est_confirmee' => true]);
        }

        app(PresenceService::class)->initialiserPresencesPourSeance($seanceFormation);

        if (
            !$seanceFormation->est_cloturee
            && !$this->estSeanceEnCours($seanceFormation)
            && !($seanceFormation->forcer_confirmation_apprenant ?? false)
        ) {
            $this->pushServiceMessage(
                'warning',
                __('Confirmation apprenant inactive'),
                __("Cette séance est déjà passée (n'est plus en cours) : les apprenants ne recevront pas de demande pour confirmer leur présence, sauf si vous forcez la demande.")
            );
        }
    }

    public function beforeUpdateRules(array &$data, $id): void
    {
        if (array_key_exists('forcer_confirmation_apprenant', $data)) {
            $this->pendingForcerConfirmationUpdate[(int) $id] = (bool) $data['forcer_confirmation_apprenant'];
        }
    }

    public function afterUpdateRules(SeanceFormation $seanceFormation, $id): void
    {
        $key = (int) $id;
        if (array_key_exists($key, $this->pendingForcerConfirmationUpdate)) {
            $forcer = $this->pendingForcerConfirmationUpdate[$key];
            unset($this->pendingForcerConfirmationUpdate[$key]);

            if (Schema::hasColumn('seance_formations', 'forcer_confirmation_apprenant')) {
                $seanceFormation->forceFill(['forcer_confirmation_apprenant' => $forcer])->save();
            }
        }
    }

    /**
     * Indique si le créneau de la séance de formation est actuellement en cours.
     */
    public function estSeanceEnCours(SeanceFormation $seanceFormation, ?Carbon $now = null): bool
    {
        $now = $now ? $now->copy() : Carbon::now();
        $seanceFormation->loadMissing('seancePlanning');
        $codeSeance = $seanceFormation->seancePlanning?->code_seance;
        if (!$codeSeance || !$seanceFormation->date_seance) {
            return false;
        }

        [$start, $end] = app(SeanceService::class)
            ->getSeanceTimeRange($codeSeance, Carbon::parse($seanceFormation->date_seance));

        return $now->between($start, $end);
    }

    /**
     * Indique si le créneau de la séance de formation est déjà terminé.
     */
    public function estSeancePassee(SeanceFormation $seanceFormation, ?Carbon $now = null): bool
    {
        $now = $now ? $now->copy() : Carbon::now();
        $seanceFormation->loadMissing('seancePlanning');
        $codeSeance = $seanceFormation->seancePlanning?->code_seance;
        if (!$codeSeance || !$seanceFormation->date_seance) {
            return false;
        }

        [, $end] = app(SeanceService::class)
            ->getSeanceTimeRange($codeSeance, Carbon::parse($seanceFormation->date_seance));

        return $now->gt($end);
    }

    /**
     * Active ou désactive le forçage de demande de confirmation côté apprenants.
     *
     * @throws BlException
     */
    public function forcerConfirmationApprenant(int $seanceFormationId, bool $forcer = true): SeanceFormation
    {
        $seanceFormation = $this->find($seanceFormationId);
        if (!$seanceFormation) {
            throw new BlException(__("Séance de formation introuvable."));
        }

        if ($seanceFormation->est_cloturee) {
            throw new BlException(__("Impossible de forcer la confirmation : cette séance est déjà clôturée."));
        }

        if (!Schema::hasColumn('seance_formations', 'forcer_confirmation_apprenant')) {
            throw new BlException(__("La colonne forcer_confirmation_apprenant est absente : veuillez exécuter php artisan migrate."));
        }

        $seanceFormation->forceFill(['forcer_confirmation_apprenant' => $forcer])->save();

        return $seanceFormation->refresh();
    }

    /**
     * Clôture la séance de formation et marque les apprenants non confirmés comme absents.
     *
     * @throws BlException
     */
    public function cloturerSeance(int $seanceFormationId): SeanceFormation
    {
        $seanceFormation = $this->find($seanceFormationId);
        if (!$seanceFormation) {
            throw new BlException(__("Séance de formation introuvable."));
        }

        if (!$seanceFormation->est_cloturee) {
            $this->update($seanceFormation, ['est_cloturee' => true]);
            $seanceFormation->refresh();
        }

        app(PresenceService::class)->marquerNonConfirmesAbsents($seanceFormation->id);

        return $seanceFormation;
    }
}
