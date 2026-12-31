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
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgRealisationTache\Services\SituationPedagogiqueService;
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

            $this->fieldsFilterable[] = $this->generateRelationFilter(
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
        }

        // Groupe
        if ($showGroupeFilter) {
            $groupeService = new GroupeService();
            $groupesList = $isFormateur ? $formateurGroupes : $groupeService->all();

            $this->fieldsFilterable[] = $this->generateRelationFilter(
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
        }

        // AffectationProjet
        $affectationProjetService = new AffectationProjetService();
        $affectationProjets = match (true) {
            $isFormateur && $formateurId !== null => $affectationProjetService->getAffectationProjetsByFormateurId((int) $formateurId),
            $isApprenant && $apprenantId !== null => $affectationProjetService->getAffectationProjetsByApprenantId((int) $apprenantId),
            default => AffectationProjet::all(),
        };

        $this->fieldsFilterable[] = $this->generateRelationFilter(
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
        $this->fieldsFilterable[] = $filterEquipe;

        // --- FILTRE SITUATION PEDAGOGIQUE (Macro-situations & Personnalisée) ---
        $this->fieldsFilterable[] = [
            'label' => __('PkgRealisationTache::realisationTache.situation_pedagogique'),
            'field' => 'situation_pedagogique',
            'type' => 'ManyToOne',
            'options' => app(SituationPedagogiqueService::class)->getSituationFilterOptions(),
        ];

        // --- ETAT REALISATION TACHE : choix selon AffectationProjet, Formateur ou Admin ---
        $etatService = new EtatRealisationTacheService();
        if ($affectationProjet && $affectationProjet->projet?->formateur) {
            $etats = $affectationProjet->projet->formateur->etatRealisationTaches()->with('sysColor')->orderBy('ordre')->get();
        } elseif ($isFormateur && $formateurId !== null) {
            $etats = $etatService->getEtatRealisationTacheByFormateurId((int) $formateurId);
        } elseif ($isAdmin) {
            $etats = EtatRealisationTache::with('sysColor')->orderBy('ordre')->get();
        } else {
            $etats = collect();
        }

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationTache::etatRealisationTache.plural'),
            'etat_realisation_tache_id',
            EtatRealisationTache::class,
            'nom',
            $etats
        );

        // --- WORKFLOW TACHE (état SoliCode) ---
        $workflowService = new WorkflowTacheService();
        $workflows = $workflowService->all();

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgRealisationTache::workflowTache.plural'),
            'etatRealisationTache.WorkflowTache.Code',
            WorkflowTache::class,
            'code',
            'code',
            $workflows
        );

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

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgApprenants::apprenant.plural'),
            'RealisationProjet.Apprenant_id',
            Apprenant::class,
            'id',
            'id',
            $apprenants
        );

        // Réalisation du projet (permet la présélection directe depuis ?filters[realisation_projet_id]=...)
        $activeRealisationProjetId = $activeFilters['realisation_projet_id'] ?? null;
        $realisationProjetQuery = RealisationProjet::query()
            ->setEagerLoads([])
            ->with([
                'affectationProjet.projet:id,titre,formateur_id',
                'apprenant:id,nom,prenom',
            ])
            ->latest('id');

        if ($isFormateur && $formateurId !== null) {
            $realisationProjetQuery->whereHas('affectationProjet.projet', static fn ($q) => $q->where('formateur_id', (int) $formateurId));
        } elseif ($isApprenant && $apprenantId !== null) {
            $realisationProjetQuery->where('apprenant_id', (int) $apprenantId);
        }
        if ($affectationProjetId) {
            $realisationProjetQuery->where('affectation_projet_id', (int) $affectationProjetId);
        }

        $realisationProjetsList = RealisationProjet::withScope(static fn () => $realisationProjetQuery->limit(150)->get());

        if (!empty($activeRealisationProjetId) && is_numeric($activeRealisationProjetId)) {
            $selectedRpId = (int) $activeRealisationProjetId;
            if (!$realisationProjetsList->contains('id', $selectedRpId)) {
                $selectedRp = RealisationProjet::withScope(
                    static fn () => RealisationProjet::query()
                        ->setEagerLoads([])
                        ->with([
                            'affectationProjet.projet:id,titre,formateur_id',
                            'apprenant:id,nom,prenom',
                        ])
                        ->find($selectedRpId)
                );
                if ($selectedRp) {
                    $realisationProjetsList->prepend($selectedRp);
                }
            }
        }

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationProjets::realisationProjet.plural'),
            'realisation_projet_id',
            RealisationProjet::class,
            'id',
            $realisationProjetsList
        );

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

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCreationTache::tache.plural'),
            'tache_id',
            Tache::class,
            'titre',
            $taches
        );

        if (!$isApprenant) {
            $this->fieldsFilterable[] = [
                'label' => __('Passé par rattrapage'),
                'field' => 'is_rattrapage',
                'type' => 'Boolean',
                'placeholder' => __('Rattrapage'),
                'options' => [
                    ['id' => '1', 'label' => __('Oui (rattrapage)')],
                    ['id' => '0', 'label' => __('Non (1er essai)')],
                ],
            ];
        }
    }
}
