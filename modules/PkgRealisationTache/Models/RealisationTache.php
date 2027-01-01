<?php

namespace Modules\PkgRealisationTache\Models;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Auth;
use Modules\PkgRealisationProjets\Models\LivrablesRealisation;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\Base\BaseRealisationTache;

class RealisationTache extends BaseRealisationTache
{
    public array $statInvalidationDomains = [
        ['domain' => 'taches', 'groupe_path' => 'realisationProjet.affectationProjet.groupe_id'],
        ['domain' => 'live_coding', 'groupe_path' => 'realisationProjet.affectationProjet.groupe_id'],
        ['domain' => 'accompagnements', 'groupe_path' => 'realisationProjet.affectationProjet.groupe_id'],
        ['domain' => 'centre', 'groupe_path' => null],
    ];

    protected $casts = [
        'is_live_coding' => 'boolean',
        'is_rattrapage' => 'boolean',
        'is_parallel_allowed' => 'boolean',
    ];

    public function getFillable()
    {
        return array_values(array_unique(array_merge(parent::getFillable(), [
            'is_rattrapage',
            'is_parallel_allowed',
        ])));
    }

    protected $with = [
        'tache.livrables',
        'realisationProjet.apprenant',
        'etatRealisationTache',
        'livrablesRealisations',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->ownerRelationPath = 'RealisationProjet.AffectationProjet.Projet.Formateur.user,RealisationProjet.AffectationProjet.evaluateurs.user,RealisationProjet.Apprenant.user';

        // Colonne dynamique : formateur_name
        $sql = "SELECT f.nom
        FROM realisation_projets rp
        JOIN affectation_projets ap ON ap.id = rp.affectation_projet_id
        JOIN projets p ON p.id = ap.projet_id
        JOIN formateurs f ON f.id = p.formateur_id
        WHERE rp.id = realisation_taches.realisation_projet_id";
        static::addDynamicAttribute('formateur_name', $sql);
    }

    protected static function booted(): void
    {
        static::addGlobalScope('apprenant_actif', function (Builder $builder) {
            $builder->whereHas('realisationProjet', function ($q) {
                $q->whereHas('apprenant', function ($q) {
                    $q->where('actif', true);
                });
            });
        });
    }

    public function autresLiveCoding()
    {
        return $this->hasMany(RealisationTache::class, 'tache_id', 'tache_id')
            ->whereHas('realisationProjet', function ($q) {
                $q->where('affectation_projet_id', $this->realisationProjet?->affectation_projet_id)
                    ->where('apprenant_id', '!=', $this->realisationProjet?->apprenant_id);
            })
            ->where('is_live_coding', true);
    }

    public function liveCodings(): HasMany
    {
        return $this->hasMany(LiveCoding::class, 'realisation_tache_id')
            ->orderBy('date_passage', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Remplacé par livrablesRealisations pour optimisation.
     * Récupère les réalisations des livrables associés à la tâche de cette réalisation,
     * uniquement pour l'apprenant lié à cette RealisationTache.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getRealisationLivrable()
    {
        return LivrablesRealisation::whereHas('livrable', function ($query) {
            $query->whereHas('taches', function ($q) {
                $q->where('id', $this->tache_id);
            });
        })
            ->whereHas('realisationProjet', function ($q) {
                $q->where('apprenant_id', $this->realisationProjet?->apprenant_id);
            })
            ->get();
    }

    public function livrablesRealisations(): HasManyThrough
    {
        return $this->hasManyThrough(
            LivrablesRealisation::class,
            RealisationProjet::class,
            'id',
            'realisation_projet_id',
            'realisation_projet_id',
            'id'
        );
    }

    public function __toString()
    {
        return ($this->tache?->titre ?? '') . ' - ' . ($this->realisationProjet?->apprenant ?? '');
    }

    /**
     * Détermine si la tâche réalisée est une épreuve de Prototype (Phase d'évaluation N2).
     */
    public function isPrototype(): bool
    {
        return $this->tache?->isPrototype() ?? false;
    }

    /**
     * Détermine si la tâche évalue des RealisationUaPrototype (phase N2 ou Live Coding hors N3).
     */
    public function isPrototypeEvaluation(): bool
    {
        if ($this->isProjetEvaluation()) {
            return false;
        }

        return $this->isPrototype() || (bool) ($this->tache?->is_live_coding_task ?? false);
    }

    /**
     * Détermine si la tâche évalue des RealisationUaProjet (phase N3).
     */
    public function isProjetEvaluation(): bool
    {
        return $this->tache?->phaseEvaluation?->code === 'N3';
    }

    /**
     * Retourne l'ID de l'évaluateur (ou formateur évaluateur) connecté, ou null.
     */
    public function currentEvaluateurId(): ?int
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        if ($user->hasRole('evaluateur')) {
            return $user->evaluateur?->id;
        }

        if ($user->hasRole('formateur')) {
            $evaluateurs = $this
                ->realisationProjet?->affectationProjet?->evaluateurs
                ?->pluck('id');

            if ($evaluateurs !== null && $evaluateurs->contains($user->evaluateur?->id)) {
                return $user->evaluateur?->id;
            }
        }

        return null;
    }

    /**
     * Moyenne des notes (correspond à $this->note).
     */
    public function getAverageNote(): ?float
    {
        return $this->note !== null
            ? round((float) $this->note, 2)
            : null;
    }

    /**
     * Note personnelle de l'évaluateur connecté.
     */
    public function getPersonalNote(): ?float
    {
        $evalId = $this->currentEvaluateurId();
        if (!$evalId) {
            return null;
        }

        $eval = $this->relationLoaded('evaluationRealisationTaches')
            ? $this->evaluationRealisationTaches->firstWhere('evaluateur_id', $evalId)
            : $this->evaluationRealisationTaches()
                ->where('evaluateur_id', $evalId)
                ->first();

        return $eval?->note !== null
            ? round((float) $eval->note, 2)
            : null;
    }

    /**
     * Détermine si l'utilisateur connecté peut éditer la note.
     */
    public function canEditNote(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        if (!$this->id) {
            return true;
        }

        return $user->hasAnyRole(['formateur', 'evaluateur']);
    }

    /**
     * Note à afficher (note personnelle si évaluateurs définis, sinon moyenne).
     */
    public function getDisplayNote(): ?float
    {
        $evaluateurs = $this
            ->realisationProjet?->affectationProjet?->evaluateurs?->pluck('id');

        if ($evaluateurs !== null && $evaluateurs->isNotEmpty()) {
            if (($personal = $this->getPersonalNote()) !== null) {
                return $personal;
            }

            return null;
        }

        return $this->getAverageNote();
    }

    /**
     * Barème max pour la note = note de la tâche liée.
     */
    public function getMaxNote(): ?float
    {
        return $this->tache?->note !== null
            ? round((float) $this->tache->note, 2)
            : null;
    }

    /**
     * Retourne le message à afficher (message personnel ou remarque_evaluateur).
     */
    public function getDisplayMessage(): ?string
    {
        $evaluateurs = $this
            ->realisationProjet?->affectationProjet?->evaluateurs
            ?->pluck('id');

        if ($evaluateurs !== null && $evaluateurs->isNotEmpty()) {
            if ($msg = $this->getPersonalMessage()) {
                return $msg;
            }

            return '';
        }

        return $this->remarque_evaluateur;
    }

    /**
     * Retourne le message personnel de l'évaluateur ou formateur assigné.
     */
    public function getPersonalMessage(): ?string
    {
        $evalId = $this->currentEvaluateurId();
        if (!$evalId) {
            return null;
        }

        $eval = $this->relationLoaded('evaluationRealisationTaches')
            ? $this->evaluationRealisationTaches->firstWhere('evaluateur_id', $evalId)
            : $this->evaluationRealisationTaches()
                ->where('evaluateur_id', $evalId)
                ->first();

        return $eval?->message;
    }

    public function generateReference(): string
    {
        return ($this->realisationProjet?->reference ?? '') . '-' . ($this->tache?->reference ?? '');
    }

    /**
     * Calcule le barème total (somme des barèmes notés des UA ou barème de la tâche).
     */
    public function getBaremeTotalNotes(): float|int
    {
        if ($this->relationLoaded('realisationUaProjets') && $this->relationLoaded('realisationUaPrototypes')) {
            $projets = $this->realisationUaProjets;
            $prototypes = $this->realisationUaPrototypes;

            if ($projets->isEmpty() && $prototypes->isEmpty()) {
                return $this->tache?->note ?? 0;
            }

            return $projets->whereNotNull('note')->sum('bareme')
                + $prototypes->whereNotNull('note')->sum('bareme');
        }

        $hasProjet = $this->realisationUaProjets()->exists();
        $hasPrototype = $this->realisationUaPrototypes()->exists();

        if (!$hasProjet && !$hasPrototype) {
            return $this->tache?->note ?? 0;
        }

        $sumProjet = $this->realisationUaProjets()
            ->whereNotNull('note')
            ->sum('bareme');

        $sumPrototype = $this->realisationUaPrototypes()
            ->whereNotNull('note')
            ->sum('bareme');

        return $sumProjet + $sumPrototype;
    }

    /**
     * Indique si la tâche est éligible au Live Coding.
     */
    public function isLiveCodingEligible(): bool
    {
        return (bool) ($this->tache?->is_live_coding_task ?? false);
    }

    /**
     * Retourne le seuil effectif de Live Coding (%) pour cette tâche et cette affectation.
     */
    public function getSeuilLiveCoding(): int
    {
        if ($this->tacheAffectation && !is_null($this->tacheAffectation->seuil_live_coding)) {
            return (int) $this->tacheAffectation->seuil_live_coding;
        }

        $tache = $this->tache ?? $this->tacheAffectation?->tache;
        if ($tache && !is_null($tache->seuil_live_coding)) {
            return (int) $tache->seuil_live_coding;
        }

        $affectation = $this->realisationProjet?->affectationProjet ?? $this->tacheAffectation?->affectationProjet;
        if ($affectation && !is_null($affectation->seuil_live_coding)) {
            return (int) $affectation->seuil_live_coding;
        }

        return 50;
    }

    /**
     * Retourne le pourcentage de réalisation collective actuel du groupe pour cette tâche.
     */
    public function getProgressionCollective(): ?float
    {
        return $this->tacheAffectation?->pourcentage_realisation_cache;
    }

    /**
     * Retourne les équipes du projet courant auxquelles appartient l'apprenant.
     *
     * @return \Illuminate\Support\Collection<\Modules\PkgCreationProjet\Models\EquipeProjet>
     */
    public function getEquipesApprenant(): \Illuminate\Support\Collection
    {
        $apprenant = $this->realisationProjet?->apprenant;
        if (!$apprenant) {
            return collect();
        }

        $projetId = $this->realisationProjet?->affectationProjet?->projet_id
            ?? $this->tache?->projet_id;

        if (!$apprenant->relationLoaded('equipeProjets')) {
            $apprenant->load('equipeProjets.sysColor');
        }

        if (!$projetId) {
            return $apprenant->equipeProjets;
        }

        return $apprenant->equipeProjets->where('projet_id', $projetId)->values();
    }
}
