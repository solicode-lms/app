<?php

namespace Modules\PkgAbsences\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Services\Base\BaseSeancePlanningService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgFormation\Services\FormateurService;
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

    /**
     * Retourne les séances planifiées du formateur correspondant au jour et au créneau actif
     * qui n'ont pas encore été lancées en SeanceFormation à cette date (lecture pure sans auto-création).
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
     * Détermine l'état de confirmation pour la séance horaire en cours :
     * - mode = 'confirm' si une SeancePlanning existe sur ce créneau sans SeanceFormation du jour,
     * - mode = 'create' si aucune SeancePlanning ni SeanceFormation n'existe sur ce créneau,
     * - mode = null si hors séance ou si une SeanceFormation a déjà été lancée sur ce créneau.
     */
    public function getEtatConfirmationCourante(
        int $formateurId,
        ?Carbon $now = null,
        ?string $forceCodeSeance = null
    ): array {
        $now = $now ? $now->copy() : Carbon::now();
        $seances = collect(app(SeanceService::class)->getSeances())->keyBy('id');

        $seanceCourante = $forceCodeSeance !== null
            ? ($seances->get($forceCodeSeance) ?? ['id' => $forceCodeSeance, 'nom' => $forceCodeSeance])
            : app(SeanceService::class)->getCurrentSeance($now);

        $base = [
            'has_active_seance' => false,
            'mode' => null,
            'already_launched' => false,
            'seance' => null,
            'plannings' => new Collection(),
            'groupes' => new Collection(),
            'has_emploi_temp' => false,
        ];

        if ($seanceCourante === null) {
            return $base;
        }

        $codeSeance = $seanceCourante['id'];
        $dateStr = $now->toDateString();
        $jourSemaine = $now->dayOfWeekIso;

        $dejaLancee = SeanceFormation::query()
            ->whereDate('date_seance', $dateStr)
            ->whereHas('seancePlanning', function (Builder $q) use ($formateurId, $codeSeance) {
                $q->where('code_seance', $codeSeance)
                    ->whereHas('emploiTemps', fn (Builder $et) => $et->where('formateur_id', $formateurId));
            })
            ->exists();

        $seancePayload = [
            'code_seance' => $codeSeance,
            'seance_nom' => $seanceCourante['nom'] ?? $codeSeance,
            'jour_semaine' => $jourSemaine,
            'jour_semaine_label' => SeancePlanning::JOURS_SEMAINE[$jourSemaine] ?? ('Jour ' . $jourSemaine),
            'date_seance' => $now->format('d/m/Y'),
            'date_seance_iso' => $dateStr,
        ];

        $base['has_active_seance'] = true;
        $base['seance'] = $seancePayload;

        if ($dejaLancee) {
            return array_merge($base, ['already_launched' => true, 'has_emploi_temp' => true]);
        }

        $plannings = $this->getPlanningsAConfirmerPourFormateur($formateurId, $now, $codeSeance);
        if ($plannings->isNotEmpty()) {
            return array_merge($base, ['mode' => 'confirm', 'plannings' => $plannings, 'has_emploi_temp' => true]);
        }

        $hasEmploiTemp = EmploiTemp::query()
            ->where('formateur_id', $formateurId)
            ->where('est_actif', true)
            ->whereDate('date_debut', '<=', $dateStr)
            ->whereDate('date_fin', '>=', $dateStr)
            ->exists();

        $formateur = app(FormateurService::class)->find($formateurId);
        $groupes = $formateur ? $formateur->groupes()->orderBy('nom')->get() : new Collection();

        return array_merge($base, [
            'mode' => 'create',
            'groupes' => $groupes,
            'has_emploi_temp' => $hasEmploiTemp,
        ]);
    }

    /**
     * Crée (si besoin) l'emploi du temps jusqu'au 31/07, crée uniquement la SeancePlanning
     * du créneau courant pour le groupe choisi, la confirme et lance la SeanceFormation.
     *
     * @throws BlException
     */
    public function creerEtConfirmerSeanceCourante(
        int $formateurId,
        int $groupeId,
        ?Carbon $now = null,
        ?string $forceCodeSeance = null,
        ?string $remarque = null
    ): array {
        $now = $now ? $now->copy() : Carbon::now();
        $seanceCourante = $forceCodeSeance !== null
            ? ['id' => $forceCodeSeance]
            : app(SeanceService::class)->getCurrentSeance($now);

        if ($seanceCourante === null) {
            throw new BlException(__("Aucune séance horaire active en ce moment."));
        }

        $codeSeance = $seanceCourante['id'];
        $codesValides = array_column(app(SeanceService::class)->getSeances(), 'id');
        if (!in_array($codeSeance, $codesValides, true)) {
            throw new BlException(__("Code de séance invalide : {$codeSeance}."));
        }

        $formateur = app(FormateurService::class)->find($formateurId);
        if (!$formateur || !$formateur->groupes()->where('groupes.id', $groupeId)->exists()) {
            throw new BlException(__("Ce groupe n'est pas rattaché à votre profil formateur."));
        }

        return DB::transaction(function () use ($formateurId, $groupeId, $now, $codeSeance, $remarque) {
            $emploiTemp = app(EmploiTempService::class)->ensureEmploiTempPourFormateurEtDate($formateurId, $now);

            $planning = $this->findOrCreatePlanning(
                $emploiTemp->id,
                $groupeId,
                $now->dayOfWeekIso,
                $codeSeance,
                true,
                $remarque
            );

            $seanceFormation = app(SeanceFormationService::class)->create([
                'seance_planning_id' => $planning->id,
                'date_seance' => $now->toDateString(),
                'remarque' => $remarque,
                'est_cloturee' => false,
            ]);

            return [
                'emploi_temp' => $emploiTemp,
                'seance_planning' => $planning,
                'seance_formation' => $seanceFormation,
            ];
        });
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
