<?php

namespace Modules\PkgAbsences\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Services\Base\BaseSeanceFormationService;
use Modules\PkgAbsences\Services\Traits\SeanceFormation\SeanceFormationActionsTrait;
use Modules\PkgAbsences\Services\Traits\SeanceFormation\SeanceFormationAutoTrait;
use Modules\PkgAbsences\Services\Traits\SeanceFormation\SeanceFormationFilterTrait;
use Modules\PkgAbsences\Services\Traits\SeanceFormation\SeanceFormationStatsTrait;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Service métier SeanceFormation — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class SeanceFormationService extends BaseSeanceFormationService
{
    use SeanceFormationActionsTrait;
    use SeanceFormationAutoTrait;
    use SeanceFormationFilterTrait;
    use SeanceFormationStatsTrait;

    protected ?int $tableRefreshInterval = 3000;
    protected array $index_with_relations = ['seancePlanning.groupe', 'seancePlanning.emploiTemps.formateur'];
    protected ?bool $pendingForcerConfirmationCreate = null;
    protected ?bool $pendingEstCreeeAutoCreate = null;
    protected array $pendingForcerConfirmationUpdate = [];

    protected array $filterableFieldNames = [
        'seance_planning_id',
        'date_seance',
        'date_debut',
        'date_fin',
        'seancePlanning.code_seance',
        'seancePlanning.groupe_id',
        'seancePlanning.emploiTemps.formateur_id',
        'etat_seance',
        'mode_creation',
    ];

    public function defaultSort($query)
    {
        return $query
            ->orderByDesc('seance_formations.date_seance')
            ->orderByDesc('seance_formations.id');
    }

    /**
     * Pré-remplit la date du jour, l'état non clôturé et les métadonnées calculées
     * (groupe, créneau horaire et code S1-S3) à partir de la séance planifiée choisie.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function dataCalcul(array $data): array
    {
        $result = parent::dataCalcul($data);
        $hasId = !empty($result['id']);

        if (!$hasId) {
            if (empty($result['date_seance'])) {
                $result['date_seance'] = Carbon::now()->toDateString();
            }
            if (!array_key_exists('est_cloturee', $result) || $result['est_cloturee'] === null) {
                $result['est_cloturee'] = false;
            }
        }

        $groupeLabel = '';
        $creneauLabel = '';
        $codeSeanceCalcule = '';

        $planningId = (int) ($result['seance_planning_id'] ?? 0);
        if ($planningId > 0) {
            $planning = SeancePlanning::with('groupe')->find($planningId);
            if ($planning) {
                if ($planning->groupe) {
                    $codeGrp = (string) ($planning->groupe->code ?? '');
                    $nomGrp = (string) ($planning->groupe->nom ?? '');
                    $groupeLabel = ($codeGrp !== '' && $nomGrp !== '' && $codeGrp !== $nomGrp)
                        ? "{$codeGrp} — {$nomGrp}"
                        : ($codeGrp !== '' ? $codeGrp : $nomGrp);
                }

                $codeSeanceCalcule = (string) ($planning->code_seance ?? '');
                $seanceMeta = collect(app(SeanceService::class)->getSeances())->firstWhere('id', $codeSeanceCalcule);
                $creneauLabel = $seanceMeta['nom'] ?? $codeSeanceCalcule;
            }
        }

        $result['groupe_label'] = $groupeLabel;
        $result['creneau_label'] = $creneauLabel;
        $result['code_seance_calcule'] = $codeSeanceCalcule;

        return $result;
    }

    /**
     * Sérialise la séance, son créneau, ses compteurs et ses URLs d'action pour ActiveUI.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing(['seancePlanning.groupe', 'seancePlanning.emploiTemps.formateur']);

        $data = parent::serializeItem($item);
        $data['date_seance'] = $item->date_seance ? Carbon::parse($item->date_seance)->format('Y-m-d') : null;

        $planning = $item->seancePlanning;
        $codeSeance = $planning?->code_seance ?? '—';
        $seanceMeta = collect(app(SeanceService::class)->getSeances())->firstWhere('id', $codeSeance);
        $horaire = (!empty($seanceMeta['debut']) && !empty($seanceMeta['fin']))
            ? "{$seanceMeta['debut']}–{$seanceMeta['fin']}"
            : null;
        $groupe = $planning?->groupe;
        $formateur = $planning?->emploiTemps?->formateur;

        $counts = app(PresenceService::class)->getStatutCountsForSeance((int) $item->id);
        $total = array_sum($counts);
        $pct = static fn (int $n): float => $total > 0 ? round(($n / $total) * 100, 1) : 0.0;

        return array_merge($data, [
            'seancePlanning_label' => $planning ? (string) $planning : null,
            'code_seance' => $codeSeance,
            'seance_horaire' => $horaire,
            'date_seance_label' => $item->date_seance ? Carbon::parse($item->date_seance)->format('d/m/Y') : '—',
            'groupe_label' => $groupe ? ($groupe->code ?? $groupe->nom) : null,
            'formateur_label' => $formateur ? (string) $formateur : null,
            'statut_counts' => array_merge($counts, [
                'total' => $total,
                'pct_present' => $pct((int) $counts['PRESENT']),
                'pct_a_verifier' => $pct((int) $counts['A_VERIFIER']),
                'pct_en_attente' => $pct((int) $counts['EN_ATTENTE']),
                'pct_absent' => $pct((int) $counts['ABSENT']),
            ]),
            'show_url' => Route::has('seanceFormations.show') ? route('seanceFormations.show', ['seanceFormation' => $item->id]) : null,
            'valider_confirmes_url' => Route::has('seanceFormations.validerConfirmes') ? route('seanceFormations.validerConfirmes', ['id' => $item->id]) : null,
            'cloturer_url' => Route::has('seanceFormations.cloturer') ? route('seanceFormations.cloturer', ['id' => $item->id]) : null,
        ]);
    }

    public function beforeCreateRules(array &$data): void
    {
        $this->pendingForcerConfirmationCreate = array_key_exists('forcer_confirmation_apprenant', $data)
            ? (bool) $data['forcer_confirmation_apprenant']
            : null;
        $this->pendingEstCreeeAutoCreate = array_key_exists('est_creee_automatiquement', $data)
            ? (bool) $data['est_creee_automatiquement']
            : false;
        $data['est_creee_automatiquement'] = $this->pendingEstCreeeAutoCreate;

        $dateSeance = !empty($data['date_seance']) ? Carbon::parse($data['date_seance'])->startOfDay() : Carbon::now()->startOfDay();
        $data['date_seance'] = $dateSeance->toDateString();

        if (empty($data['seance_planning_id'])) {
            $groupeId = $data['groupe_id'] ?? null;
            $seanceService = app(SeanceService::class);
            $codeSeance = $data['code_seance'] ?? $seanceService->getLastOrCurrentSeance()['id'];
            $formateurId = $data['formateur_id'] ?? session('formateur_id') ?? Auth::user()?->formateur?->id;

            if (empty($groupeId) || empty($formateurId)) {
                throw new BlException(__("Le groupe et le formateur sont obligatoires pour créer automatiquement la séance planning."));
            }
            if (!in_array($codeSeance, array_column($seanceService->getSeances(), 'id'), true)) {
                throw new BlException(__("Code de séance invalide : {$codeSeance}."));
            }

            $emploiTemp = app(EmploiTempService::class)->ensureEmploiTempPourFormateurEtDate((int) $formateurId, $dateSeance);
            $planning = app(SeancePlanningService::class)->findOrCreatePlanning($emploiTemp->id, (int) $groupeId, $dateSeance->dayOfWeekIso, $codeSeance, true);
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

    public function afterCreateRules(SeanceFormation $seanceFormation): void
    {
        $updates = [];
        if ($this->pendingForcerConfirmationCreate !== null && Schema::hasColumn('seance_formations', 'forcer_confirmation_apprenant')) {
            $updates['forcer_confirmation_apprenant'] = $this->pendingForcerConfirmationCreate;
        }
        if (
            $this->pendingEstCreeeAutoCreate !== null
            && Schema::hasColumn('seance_formations', 'est_creee_automatiquement')
            && (bool) $seanceFormation->est_creee_automatiquement !== $this->pendingEstCreeeAutoCreate
        ) {
            $updates['est_creee_automatiquement'] = $this->pendingEstCreeeAutoCreate;
        }
        $this->pendingForcerConfirmationCreate = null;
        $this->pendingEstCreeeAutoCreate = null;
        if (!empty($updates)) {
            $seanceFormation->forceFill($updates)->save();
            $seanceFormation->refresh();
        }

        $planningService = app(SeancePlanningService::class);
        $planning = $planningService->find((int) $seanceFormation->seance_planning_id);
        if ($planning && !$planning->est_confirmee) {
            $planningService->update($planning, ['est_confirmee' => true]);
        }

        app(PresenceService::class)->initialiserPresencesPourSeance($seanceFormation);
        $this->cloturerSeancesAutomatiquesPrecedentes($seanceFormation);

        if (
            !$seanceFormation->est_creee_automatiquement
            && !$seanceFormation->est_cloturee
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
     * Inclut les mises à jour de présences dans le hash de polling.
     */
    public function getRefreshVersionHash(array $params = []): ?string
    {
        $base = parent::getRefreshVersionHash($params);
        if ($base === null) {
            return null;
        }

        try {
            $pMax = (string) (Presence::query()->max('updated_at') ?? '');

            return md5($base . '|' . $pMax);
        } catch (\Throwable) {
            return $base;
        }
    }
}
