<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Illuminate\Support\Facades\Auth;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\WorkflowTacheService;

/**
 * Trait dédié à l'initialisation stateless des filtres DataGrid V3 pour RealisationTache.
 *
 * Remplace les appels ViewStateService / SessionState par `$this->getActiveFilters()` et `Auth::user()`.
 */
trait RealisationTacheFilterTrait
{
    /**
     * Déclare tous les champs filtrables (y compris filtres relationnels et situations pédagogiques)
     * sans déclencher `initFieldsFilterable()` ni requêter la BDD.
     *
     * @return array<int, string>
     */
    public function getFilterableFieldNames(): array
    {
        return array_values(array_unique(array_merge(parent::getFilterableFieldNames(), [
            'realisation_projet_id',
            'RealisationProjet.AffectationProjet.Groupe.Filiere_id',
            'RealisationProjet.AffectationProjet.Groupe_id',
            'RealisationProjet.Affectation_projet_id',
            'tache.equipe_projet_id',
            'situation_pedagogique',
            'custom_etats',
            'etatRealisationTache.WorkflowTache.Code',
            'RealisationProjet.Apprenant_id',
            'is_rattrapage',
        ])));
    }

    /**
     * Retourne la correspondance `affectation_projet_id => formateur_id` pour le basculement dynamique du filtre État.
     *
     * @return array<string, int>
     */
    public function getAffectationFormateurMap(): array
    {
        return AffectationProjet::query()
            ->join('projets', 'projets.id', '=', 'affectation_projets.projet_id')
            ->whereNotNull('projets.formateur_id')
            ->pluck('projets.formateur_id', 'affectation_projets.id')
            ->mapWithKeys(static fn ($formateurId, $affectationId): array => [
                (string) $affectationId => (int) $formateurId,
            ])
            ->all();
    }

    /**
     * Déduit le formateur par défaut pour le filtre État lorsqu'aucun projet n'est explicitement sélectionné :
     * - Formateur connecté ➔ son propre `formateur_id` ;
     * - Apprenant connecté ➔ formateur du projet actif de la séance en cours (ou unique formateur de ses projets) ;
     * - Autre rôle (Admin, Responsable, Évaluateur) ➔ `null` (bascule vers le Workflow de l'école).
     */
    public function resolveDefaultFilterFormateurId(?iterable $apprenantAffectations = null): ?int
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        $isFormateur = $user->hasRole(Role::FORMATEUR_ROLE);
        $isApprenant = $user->hasRole(Role::APPRENANT_ROLE);

        if ($isFormateur) {
            $formateurId = $user->formateur?->id
                ?? Formateur::query()->where('user_id', $user->id)->value('id');

            return $formateurId ? (int) $formateurId : null;
        }

        if ($isApprenant) {
            $apprenantId = $user->apprenant?->id;
            if (!$apprenantId) {
                return null;
            }

            $affectationProjetService = app(AffectationProjetService::class);
            $currentAffectation = $affectationProjetService->getCurrentApprenantAffectation((int) $apprenantId);
            $currentFormateurId = $currentAffectation?->projet?->formateur_id;
            if ($currentFormateurId) {
                return (int) $currentFormateurId;
            }

            $affectations = $apprenantAffectations !== null
                ? collect($apprenantAffectations)
                : $affectationProjetService->getAffectationProjetsByApprenantId((int) $apprenantId);

            if ($affectations instanceof \Illuminate\Database\Eloquent\Collection) {
                $affectations->loadMissing('projet:id,formateur_id');
            }

            $formateurIds = $affectations
                ->map(static fn ($aff) => $aff?->projet?->formateur_id ? (int) $aff->projet->formateur_id : null)
                ->filter()
                ->unique()
                ->values();

            if ($formateurIds->count() === 1) {
                return (int) $formateurIds->first();
            }
        }

        return null;
    }

    /**
     * Déduit le formateur effectif pour le filtre État selon la priorité :
     * 1. Projet sélectionné (`Affectation_projet_id`, `realisation_projet_id` URL ou `tache_id`)
     * 2. Formateur déduit de la session / séance en cours (`resolveDefaultFilterFormateurId`)
     * 3. `null` si inconnu (affichage du Workflow de l'école)
     *
     * @param array<string, mixed> $activeFilters
     */
    protected function resolveFilterFormateurId(
        array $activeFilters,
        ?AffectationProjet $affectationProjet = null,
        ?iterable $apprenantAffectations = null
    ): ?int {
        if ($affectationProjet?->projet?->formateur_id) {
            return (int) $affectationProjet->projet->formateur_id;
        }

        $activeRealisationProjetId = $activeFilters['realisation_projet_id'] ?? null;
        if (!empty($activeRealisationProjetId) && is_numeric($activeRealisationProjetId)) {
            $rpFormateurId = RealisationProjet::query()
                ->setEagerLoads([])
                ->with(['affectationProjet.projet:id,formateur_id'])
                ->find((int) $activeRealisationProjetId)
                ?->affectationProjet?->projet?->formateur_id;
            if ($rpFormateurId) {
                return (int) $rpFormateurId;
            }
        }

        $activeTacheId = $activeFilters['tache_id'] ?? null;
        if (!empty($activeTacheId) && is_numeric($activeTacheId)) {
            $tacheFormateurId = Tache::query()
                ->setEagerLoads([])
                ->with(['projet:id,formateur_id'])
                ->find((int) $activeTacheId)
                ?->projet?->formateur_id;
            if ($tacheFormateurId) {
                return (int) $tacheFormateurId;
            }
        }

        return $this->resolveDefaultFilterFormateurId($apprenantAffectations);
    }

    /**
     * Initialise la liste des champs filtrables de façon stateless pour gapp-ui V3.
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];
        $activeFilters = method_exists($this, 'getActiveFilters') ? $this->getActiveFilters() : [];

        $user = Auth::user();
        $isFormateur = (bool) ($user && $user->hasRole(Role::FORMATEUR_ROLE));
        $isApprenant = (bool) ($user && $user->hasRole(Role::APPRENANT_ROLE));
        $isAdmin = !$user
            || $user->hasRole(Role::RESPONSABLE_FORMATION_ROLE)
            || $user->hasRole('root')
            || !$user->hasAnyRole([Role::FORMATEUR_ROLE, Role::APPRENANT_ROLE]);

        $formateurId = $user?->formateur?->id;
        $apprenantId = $user?->apprenant?->id;

        $showFiliereFilter = $isAdmin;
        $showGroupeFilter = $isAdmin
            || !empty($activeFilters['RealisationProjet.AffectationProjet.Groupe_id']);

        $formateurGroupes = collect();
        $formateurFilieres = collect();

        if ($isFormateur && $user) {
            $formateur = Formateur::with('groupes')->where('user_id', $user->id)->first();
            if ($formateur) {
                $formateurId ??= $formateur->id;
                $formateurGroupes = $formateur->groupes;
                $filieresIds = $formateurGroupes->pluck('filiere_id')->unique()->filter();
                $formateurFilieres = Filiere::whereIn('id', $filieresIds)->get();

                if ($filieresIds->count() > 1) {
                    $showFiliereFilter = true;
                }
                if ($formateurGroupes->count() > 1) {
                    $showGroupeFilter = true;
                }
            }
        }

        // Filière
        if ($showFiliereFilter) {
            $filiereService = new FiliereService();
            $filieres = $isFormateur ? $formateurFilieres : $filiereService->all();

            $filterFiliere = $this->generateRelationFilter(
                __('PkgFormation::filiere.plural'),
                'RealisationProjet.AffectationProjet.Groupe.Filiere_id',
                Filiere::class,
                'nom',
                'id',
                $filieres,
                'RealisationProjet.AffectationProjet.Groupe_id',
                route('groupes.getData'),
                'filiere_id'
            );
            $filterFiliere['size'] = 'sm';
            $this->fieldsFilterable[] = $filterFiliere;
        }

        // Groupe
        if ($showGroupeFilter) {
            $groupeService = new GroupeService();
            $groupesList = $isFormateur ? $formateurGroupes : $groupeService->all();

            $filterGroupe = $this->generateRelationFilter(
                __('PkgApprenants::groupe.plural'),
                'RealisationProjet.AffectationProjet.Groupe_id',
                Groupe::class,
                'code',
                'id',
                $groupesList,
                'RealisationProjet.Affectation_projet_id',
                route('affectationProjets.getData'),
                'groupe_id'
            );
            $filterGroupe['size'] = 'sm';
            $this->fieldsFilterable[] = $filterGroupe;
        }

        // AffectationProjet
        $affectationProjetService = new AffectationProjetService();
        $affectationProjets = match (true) {
            $isFormateur && $formateurId !== null => $affectationProjetService->getAffectationProjetsByFormateurId((int) $formateurId),
            $isApprenant && $apprenantId !== null => $affectationProjetService->getAffectationProjetsByApprenantId((int) $apprenantId),
            default => AffectationProjet::all(),
        };

        $filterAffectationProjet = $this->generateRelationFilter(
            __('PkgRealisationProjets::affectationProjet.plural'),
            'RealisationProjet.Affectation_projet_id',
            AffectationProjet::class,
            'id',
            'id',
            $affectationProjets,
            'tache_id',
            route('taches.getData'),
            'projet.affectationProjets.id'
        );
        $filterAffectationProjet['size'] = 'lg';
        $this->fieldsFilterable[] = $filterAffectationProjet;

        // --- FILTRE EQUIPE PROJET ---
        $affectationProjetId = $activeFilters['RealisationProjet.Affectation_projet_id'] ?? null;
        $affectationProjet = !empty($affectationProjetId) ? $affectationProjetService->find((int) $affectationProjetId) : null;
        $affectationProjetId = $affectationProjet?->id;

        $equipeProjets = $affectationProjet?->projet ? $affectationProjet->projet->equipeProjets : collect();

        $filterEquipe = $this->generateRelationFilter(
            __('PkgCreationProjet::equipeProjet.singular'),
            'tache.equipe_projet_id',
            EquipeProjet::class,
            'nom',
            'id',
            $equipeProjets,
            'tache_id',
            route('taches.getData'),
            'equipe_projet_id'
        );
        $filterEquipe['hidden'] = $equipeProjets->isEmpty();
        $filterEquipe['size'] = 'sm';
        $this->fieldsFilterable[] = $filterEquipe;

        // --- ETAT REALISATION TACHE (formateur du projet / session) OU WORKFLOW ECOLE (mutuellement exclusifs) ---
        $resolvedEtatFormateurId = $this->resolveFilterFormateurId(
            $activeFilters,
            $affectationProjet,
            $isApprenant ? $affectationProjets : null
        );

        $etatsFormateur = $resolvedEtatFormateurId !== null
            ? EtatRealisationTache::query()
                ->where('formateur_id', $resolvedEtatFormateurId)
                ->with('sysColor')
                ->orderBy('ordre')
                ->get()
            : collect();

        $filterEtatFormateur = $this->generateManyToOneFilter(
            __('PkgRealisationTache::etatRealisationTache.plural'),
            'etat_realisation_tache_id',
            EtatRealisationTache::class,
            'nom',
            $etatsFormateur
        );
        $filterEtatFormateur['hidden'] = ($resolvedEtatFormateurId === null);
        $filterEtatFormateur['size'] = 'sm';
        $this->fieldsFilterable[] = $filterEtatFormateur;

        // --- WORKFLOW TACHE (état général de l'école, affiché uniquement quand aucun formateur n'est connu) ---
        $workflowService = new WorkflowTacheService();
        $workflows = $workflowService->all();
        if ($workflows instanceof \Illuminate\Database\Eloquent\Collection) {
            $workflows->loadMissing('sysColor');
        }

        $filterWorkflowEcole = [
            'label' => __('PkgRealisationTache::workflowTache.plural'),
            'field' => 'etatRealisationTache.WorkflowTache.Code',
            'type' => 'Relation',
            'options' => collect($workflows)->map(static function (WorkflowTache $wf): array {
                $option = [
                    'id' => (string) $wf->code,
                    'label' => (string) ($wf->titre ?: $wf->code),
                ];
                if ($wf->sysColor?->hex) {
                    $option['color'] = (string) $wf->sysColor->hex;
                }

                return $option;
            })->values()->all(),
            'hidden' => ($resolvedEtatFormateurId !== null),
            'size' => 'sm',
        ];
        $this->fieldsFilterable[] = $filterWorkflowEcole;

        $equipeProjetId = $activeFilters['tache.equipe_projet_id']
            ?? $activeFilters['equipe_projet_id']
            ?? null;

        // Apprenant
        $apprenants = match (true) {
            $isFormateur && $formateurId !== null => (new FormateurService())->getApprenants((int) $formateurId),
            $isApprenant && $apprenantId !== null => (new ApprenantService())->getApprenantsDeGroupe((int) $apprenantId),
            default => Apprenant::all(),
        };

        if (!empty($equipeProjetId)) {
            $equipe = EquipeProjet::with('apprenants')->find((int) $equipeProjetId);
            if ($equipe) {
                $apprenants = $equipe->apprenants;
            }
        }

        $filterApprenant = $this->generateRelationFilter(
            __('PkgApprenants::apprenant.plural'),
            'RealisationProjet.Apprenant_id',
            Apprenant::class,
            'id',
            'id',
            $apprenants
        );
        $filterApprenant['size'] = 'md';
        $this->fieldsFilterable[] = $filterApprenant;

        // Tâches (triées par ordre croissant)
        $tacheService = new TacheService();
        $taches = match (true) {
            $isFormateur && $formateurId !== null => $tacheService->getTacheByFormateurId((int) $formateurId),
            $isApprenant && $apprenantId !== null => $tacheService->getTacheByApprenantId((int) $apprenantId),
            default => $affectationProjetId
                ? $tacheService->getTacheByAffectationProjetId((int) $affectationProjetId)
                : Tache::query()->orderBy('ordre')->orderBy('id')->get(),
        };

        if ($affectationProjet && $affectationProjet->projet_id) {
            $selectedProjetId = (int) $affectationProjet->projet_id;
            $taches = collect($taches)->filter(static function ($tache) use ($selectedProjetId) {
                return (int) $tache->projet_id === $selectedProjetId;
            })->values();
        }

        if (!empty($equipeProjetId)) {
            $taches = collect($taches)->filter(static function ($tache) use ($equipeProjetId) {
                return (string) $tache->equipe_projet_id === (string) $equipeProjetId
                    || is_null($tache->equipe_projet_id);
            })->values();
        }

        $taches = collect($taches)
            ->sortBy(static fn ($tache): array => [(int) ($tache->ordre ?? PHP_INT_MAX), (int) $tache->id])
            ->values();

        $filterTache = $this->generateManyToOneFilter(
            __('PkgCreationTache::tache.plural'),
            'tache_id',
            Tache::class,
            'titre',
            $taches
        );
        $filterTache['size'] = 'md';
        $this->fieldsFilterable[] = $filterTache;
    }
}
