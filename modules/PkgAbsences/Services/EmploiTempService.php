<?php

namespace Modules\PkgAbsences\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\PkgAbsences\Services\Base\BaseEmploiTempService;
use Modules\PkgAbsences\Services\Traits\EmploiTemp\EmploiTempActionsTrait;
use Modules\PkgAbsences\Services\Traits\EmploiTemp\EmploiTempFilterTrait;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgFormation\Services\AnneeFormationService;

/**
 * Service métier EmploiTemp — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class EmploiTempService extends BaseEmploiTempService
{
    use EmploiTempActionsTrait;
    use EmploiTempFilterTrait;

    protected ?int $tableRefreshInterval = 3000;
    protected bool $defaultGestionAutomatiqueAbsence = true;
    protected array $index_with_relations = ['formateur', 'anneeFormation', 'seancePlannings.groupe'];

    protected array $filterableFieldNames = [
        'formateur_id',
        'annee_formation_id',
        'etat_actif',
        'gestion_auto',
    ];

    public function defaultSort($query)
    {
        return $query
            ->orderByDesc('emploi_temps.est_actif')
            ->orderByDesc('emploi_temps.date_debut')
            ->orderByDesc('emploi_temps.id');
    }

    public function getDefaultGestionAutomatiqueAbsence(): bool
    {
        return $this->defaultGestionAutomatiqueAbsence;
    }

    public function setDefaultGestionAutomatiqueAbsence(bool $enabled): self
    {
        $this->defaultGestionAutomatiqueAbsence = $enabled;

        return $this;
    }

    public function estGestionAutomatiqueActive(EmploiTemp $emploiTemp): bool
    {
        if ($emploiTemp->gestion_automatique_absence === null) {
            return $this->getDefaultGestionAutomatiqueAbsence();
        }

        return (bool) $emploiTemp->gestion_automatique_absence;
    }

    /**
     * Pré-remplit les champs par défaut lors de la création dans `entityFormModal`.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function dataCalcul(array $data): array
    {
        $result = parent::dataCalcul($data);

        if (empty($result['id'])) {
            $now = Carbon::now();
            $formateurRestreintId = $this->getFormateurConnecteNonAdminId();
            if ($formateurRestreintId !== null) {
                $result['formateur_id'] = $formateurRestreintId;
            } elseif (empty($result['formateur_id'])) {
                $result['formateur_id'] = session('formateur_id') ?? Auth::user()?->formateur?->id;
            }

            if (empty($result['annee_formation_id'])) {
                $result['annee_formation_id'] = ActiveAnneeFormationService::resolveActiveId()
                    ?? app(AnneeFormationService::class)->getCurrentAnneeFormation()?->id;
            }
            if (empty($result['date_debut'])) {
                $result['date_debut'] = $now->toDateString();
            }
            if (empty($result['date_fin'])) {
                $result['date_fin'] = $this->getDateFinAnneeFormation(Carbon::parse($result['date_debut']))->toDateString();
            }
            if (empty($result['titre'])) {
                $result['titre'] = 'Emploi du temps - Du ' . Carbon::parse($result['date_debut'])->format('d/m/Y');
            }
            if (!array_key_exists('est_actif', $result) || $result['est_actif'] === null) {
                $result['est_actif'] = true;
            }
            if (!array_key_exists('gestion_automatique_absence', $result) || $result['gestion_automatique_absence'] === null) {
                $result['gestion_automatique_absence'] = $this->getDefaultGestionAutomatiqueAbsence();
            }
        }

        return $result;
    }

    /**
     * Sérialise les dates ISO, le résumé des créneaux et les URLs d'action pour ActiveUI.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing(['formateur', 'anneeFormation', 'seancePlannings.groupe']);

        $data = parent::serializeItem($item);
        $data['date_debut'] = $item->date_debut ? Carbon::parse($item->date_debut)->format('Y-m-d') : null;
        $data['date_fin'] = $item->date_fin ? Carbon::parse($item->date_fin)->format('Y-m-d') : null;

        $plannings = $item->seancePlannings ?? collect();
        $resumeGroupes = $plannings
            ->groupBy(static fn ($sp) => $sp->groupe?->code ?? $sp->groupe?->nom ?? 'Groupe')
            ->map(static fn ($items, $grp) => $grp . ' (' . $items->pluck('code_seance')->unique()->sort()->implode(', ') . ')')
            ->values()
            ->take(3)
            ->implode(' · ');

        return array_merge($data, [
            'date_debut_label' => $item->date_debut ? Carbon::parse($item->date_debut)->format('d/m/Y') : '—',
            'date_fin_label' => $item->date_fin ? Carbon::parse($item->date_fin)->format('d/m/Y') : '—',
            'formateur_label' => $item->formateur ? (string) $item->formateur : null,
            'annee_label' => $item->anneeFormation ? (string) $item->anneeFormation : null,
            'nb_creneaux' => $plannings->count(),
            'resume_groupes' => $resumeGroupes,
            'auto_active' => $item instanceof EmploiTemp ? $this->estGestionAutomatiqueActive($item) : true,
            'show_url' => Route::has('emploiTemps.show')
                ? route('emploiTemps.show', ['emploiTemp' => $item->id])
                : null,
            'activer_url' => Route::has('emploiTemps.activer')
                ? route('emploiTemps.activer', ['id' => $item->id])
                : null,
            'cloner_url' => Route::has('emploiTemps.cloner')
                ? route('emploiTemps.cloner', ['id' => $item->id])
                : null,
        ]);
    }

    public function beforeCreateRules(array &$data): void
    {
        $formateurRestreintId = $this->getFormateurConnecteNonAdminId();
        if ($formateurRestreintId !== null) {
            $data['formateur_id'] = $formateurRestreintId;
        } elseif (empty($data['formateur_id'])) {
            $data['formateur_id'] = session('formateur_id') ?? Auth::user()?->formateur?->id;
        }

        if (empty($data['formateur_id'])) {
            throw new BlException(__("Un formateur est obligatoire pour créer un emploi du temps."));
        }

        $dateDebut = !empty($data['date_debut'])
            ? Carbon::parse($data['date_debut'])->startOfDay()
            : Carbon::now()->startOfDay();
        $data['date_debut'] = $dateDebut->toDateString();

        $dateFin = !empty($data['date_fin'])
            ? Carbon::parse($data['date_fin'])->startOfDay()
            : $this->getDateFinAnneeFormation($dateDebut);
        $data['date_fin'] = $dateFin->toDateString();

        if ($dateDebut->gt($dateFin)) {
            throw new BlException(__("La date de début doit être antérieure ou égale à la date de fin."));
        }

        if (empty($data['annee_formation_id'])) {
            $data['annee_formation_id'] = app(AnneeFormationService::class)
                ->getOrCreateFromDateInscription($dateDebut)
                ->id;
        }

        if (empty($data['titre'])) {
            $data['titre'] = 'Emploi du temps - Du ' . $dateDebut->format('d/m/Y');
        }

        if (!array_key_exists('est_actif', $data)) {
            $data['est_actif'] = true;
        }

        if (!array_key_exists('gestion_automatique_absence', $data) || $data['gestion_automatique_absence'] === null) {
            $data['gestion_automatique_absence'] = $this->getDefaultGestionAutomatiqueAbsence();
        } else {
            $data['gestion_automatique_absence'] = (bool) $data['gestion_automatique_absence'];
        }
    }

    public function afterCreateRules(EmploiTemp $emploiTemp): void
    {
        if ($emploiTemp->est_actif) {
            $this->cloturerAutresEmploisActifs($emploiTemp);

            if ($this->estGestionAutomatiqueActive($emploiTemp)) {
                app(SeanceFormationService::class)->synchroniserSeancesAutomatiques(null, null, (int) $emploiTemp->formateur_id);
            }
        }
    }

    public function beforeUpdateRules(array &$data, $id): void
    {
        $formateurRestreintId = $this->getFormateurConnecteNonAdminId();
        if ($formateurRestreintId !== null && array_key_exists('formateur_id', $data)) {
            $data['formateur_id'] = $formateurRestreintId;
        }

        $existant = $this->find((int) $id);
        if (!$existant) {
            return;
        }

        if (array_key_exists('date_debut', $data) || array_key_exists('date_fin', $data)) {
            $dateDebut = Carbon::parse($data['date_debut'] ?? $existant->date_debut)->startOfDay();
            $dateFin = Carbon::parse($data['date_fin'] ?? $existant->date_fin)->startOfDay();

            if ($dateDebut->gt($dateFin)) {
                throw new BlException(__("La date de début doit être antérieure ou égale à la date de fin."));
            }
        }
    }

    public function afterUpdateRules(EmploiTemp $emploiTemp, $id): void
    {
        if ($emploiTemp->est_actif) {
            $this->cloturerAutresEmploisActifs($emploiTemp);

            if ($this->estGestionAutomatiqueActive($emploiTemp)) {
                app(SeanceFormationService::class)->synchroniserSeancesAutomatiques(null, null, (int) $emploiTemp->formateur_id);
            }
        }
    }

    public function getFormateurConnecteNonAdminId(): ?int
    {
        $user = Auth::user();
        if (
            $user
            && !$user->hasAnyRole(['root', Role::RESPONSABLE_FORMATION_ROLE])
            && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE])
        ) {
            $id = (int) ($user->formateur?->id ?? session('formateur_id') ?? 0);

            return $id > 0 ? $id : null;
        }

        return null;
    }
}
