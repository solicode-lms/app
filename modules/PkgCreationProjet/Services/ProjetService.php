<?php

namespace Modules\PkgCreationProjet\Services;

use App\Helpers\TextHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\Base\BaseProjetService;
use Modules\PkgCreationProjet\Services\Traits\Projet\ProjetActionsTrait;
use Modules\PkgCreationProjet\Services\Traits\Projet\ProjetCalculTrait;
use Modules\PkgCreationProjet\Services\Traits\Projet\ProjetCrudTrait;
use Modules\PkgCreationProjet\Services\Traits\Projet\ProjetRelationsTrait;
use Modules\PkgCreationTache\Models\PhaseProjet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Service métier Projet — architecture V3 (Base3Service / V1CompatibilityTrait) et traits métier.
 *
 * @gapp-version V3
 */
class ProjetService extends BaseProjetService
{
    use ProjetCrudTrait;
    use ProjetActionsTrait;
    use ProjetCalculTrait;
    use ProjetRelationsTrait;

    protected int $paginationLimit = 40;

    protected array $index_with_relations = [
        'filiere',
        'formateur',
        'sessionFormation',
        'livrables',
        'resources',
        'mobilisationUas.uniteApprentissage.microCompetence.competence',
        'affectationProjets.groupe',
    ];

    /**
     * Retourne les identifiants de filières distinctes des groupes du formateur
     * sur l'année de formation active.
     */
    protected function resolveFormateurFiliereIds(User $user): Collection
    {
        $activeAnneeId = ActiveAnneeFormationService::resolveActiveId();
        $formateur = Formateur::with(['groupes' => function ($q) use ($activeAnneeId): void {
                if ($activeAnneeId !== null) {
                    $q->where('annee_formation_id', $activeAnneeId);
                }
            }])
            ->where('user_id', $user->id)
            ->first();

        if (!$formateur) {
            return collect();
        }

        return $formateur->groupes
            ->pluck('filiere_id')
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * Initialise les filtres métier stateless (Filière chaînée, Groupe via affectations, Formateur).
     * Sans filtre Session de formation selon arbitrage Concepteur.
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];
        $user = Auth::user();
        $activeRoleService = app(ActiveRoleService::class);

        $isAdminOrRoot = $user instanceof User
            && $activeRoleService->hasActiveUiRole($user, [User::RESPONSABLE_FORMATION, 'root']);

        $formateurFiliereIds = (!$isAdminOrRoot && $user instanceof User)
            ? $this->resolveFormateurFiliereIds($user)
            : collect();

        if ($isAdminOrRoot || $formateurFiliereIds->count() > 1) {
            $filiereService = new FiliereService();
            $filiereIds = $this->getAvailableFilterValues('filiere_id');

            if (!$isAdminOrRoot) {
                $allowedFiliereIds = $formateurFiliereIds->map(static fn ($id) => (int) $id)->all();
                $filteredIds = array_values(array_intersect(
                    array_map('intval', $filiereIds),
                    $allowedFiliereIds
                ));
                $filiereIds = !empty($filteredIds) ? $filteredIds : $allowedFiliereIds;
            }

            $filieres = $filiereService->getByIds($filiereIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgFormation::filiere.plural'),
                'filiere_id',
                Filiere::class,
                'code',
                $filieres,
                "[name='affectationProjets.groupe_id']",
                route('groupes.getData'),
                'filiere_id'
            );
        }

        $groupeService = new GroupeService();
        $groupeIds = $this->getAvailableFilterValues('affectationProjets.groupe_id');
        $groupes = $groupeService->getByIds($groupeIds);

        $showGroupeFilter = $isAdminOrRoot;
        if (!$showGroupeFilter && $user) {
            $formateur = Formateur::where('user_id', $user->id)->first();
            if ($formateur && $formateur->groupes()->count() > 1) {
                $showGroupeFilter = true;
            }
        }

        if ($showGroupeFilter) {
            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgApprenants::groupe.singular'),
                'affectationProjets.groupe_id',
                Groupe::class,
                'code',
                $groupes
            );
        }

        if ($isAdminOrRoot) {
            $formateurService = new FormateurService();
            $formateurIds = $this->getAvailableFilterValues('formateur_id');
            $formateurs = $formateurService->getByIds($formateurIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgFormation::formateur.plural'),
                'formateur_id',
                Formateur::class,
                'nom',
                $formateurs
            );
        }
    }

    /**
     * Retourne les statistiques métier de Gestion des Projets (sans N+1).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getIndexStats(): array
    {
        $baseQuery = $this->applySystemContextScope($this->applyOwnershipScope($this->model->newQuery()));
        $total = $this->totalFilteredCount !== null ? $this->totalFilteredCount : (clone $baseQuery)->count();
        $affected = (clone $baseQuery)->whereHas('affectationProjets')->count();
        $unassigned = (clone $baseQuery)->whereDoesntHave('affectationProjets')->count();
        $evaluated = (clone $baseQuery)->whereHas('mobilisationUas')->count();

        return [
            [
                'icon' => 'fas fa-database',
                'label' => __('Total'),
                'code' => 'total',
                'value' => $total,
            ],
            [
                'icon' => 'fas fa-calendar-check',
                'label' => __('Affectés'),
                'code' => 'affected',
                'value' => $affected,
            ],
            [
                'icon' => 'fas fa-hourglass-half',
                'label' => __('Non affectés'),
                'code' => 'unassigned',
                'value' => $unassigned,
            ],
            [
                'icon' => 'fas fa-seedling',
                'label' => __('Évalués (N2/N3)'),
                'code' => 'evaluated',
                'value' => $evaluated,
            ],
        ];
    }

    /**
     * Retourne les groupes, filières et sessions scopés pour le formateur connecté
     * (sessions pré-filtrées dès l'ouverture lorsqu'il n'a qu'une seule filière).
     *
     * @return array{filieres: \Illuminate\Support\Collection, groupes: \Illuminate\Support\Collection, sessionFormations: \Illuminate\Support\Collection, groupesByFiliere: array<string, array<int, array<string, mixed>>>}
     */
    public function getFormateurSelectCollections(): array
    {
        $user = Auth::user();
        $isFormateurScoped = $user
            && $user->hasRole('formateur')
            && (!method_exists($user, 'hasAnyRole') || !$user->hasAnyRole([User::RESPONSABLE_FORMATION, 'root']));

        if ($isFormateurScoped) {
            $activeAnneeId = ActiveAnneeFormationService::resolveActiveId();
            $formateur = Formateur::with(['groupes' => function ($q) use ($activeAnneeId): void {
                    $q->with('filiere')->orderBy('code');
                    if ($activeAnneeId !== null) {
                        $q->where('annee_formation_id', $activeAnneeId);
                    }
                }])
                ->where('user_id', $user->id)
                ->first();
            $groupes = $formateur?->groupes ?? collect();
            $filieres = $groupes->pluck('filiere')->filter()->unique('id')->values();
        } else {
            $groupes = app(GroupeService::class)->all();
            $filieres = app(FiliereService::class)->all();
        }

        $sessionService = app(SessionFormationService::class);
        $sessionFormations = ($isFormateurScoped && $filieres->count() === 1)
            ? $sessionService->getData('filiere_id', $filieres->first()->id)
            : $sessionService->all();

        $groupesByFiliere = $groupes
            ->groupBy('filiere_id')
            ->mapWithKeys(static fn ($items, $filiereId) => [
                (string) $filiereId => $items->map(static fn ($g) => [
                    'id' => (int) $g->id,
                    'toString' => (string) $g,
                ])->values()->all(),
            ])
            ->all();

        return [
            'filieres' => $filieres,
            'groupes' => $groupes,
            'sessionFormations' => $sessionFormations,
            'groupesByFiliere' => $groupesByFiliere,
        ];
    }

    /**
     * Pré-sélectionne et verrouille `filiere_id` si le formateur n'a qu'une seule filière,
     * et `groupe_id` s'il n'a qu'un seul groupe.
     *
     * @return array{defaults: array<string, mixed>, lockedFields: array<int, string>}
     */
    public function getOwnedDefaultValues(): array
    {
        $config = parent::getOwnedDefaultValues();
        $config['defaults']['ordre'] = 1;

        $user = Auth::user();
        if (!$user || !$user->hasRole('formateur') || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole([User::RESPONSABLE_FORMATION, 'root']))) {
            return $config;
        }

        $activeAnneeId = ActiveAnneeFormationService::resolveActiveId();
        $formateur = Formateur::with(['groupes' => function ($q) use ($activeAnneeId): void {
                $q->with('filiere');
                if ($activeAnneeId !== null) {
                    $q->where('annee_formation_id', $activeAnneeId);
                }
            }])
            ->where('user_id', $user->id)
            ->first();
        $groupes = $formateur?->groupes ?? collect();
        $filieres = $groupes->pluck('filiere')->filter()->unique('id')->values();

        if ($filieres->count() === 1) {
            $uniqueFiliere = $filieres->first();
            $config['defaults']['filiere_id'] = (int) $uniqueFiliere->id;
            if (!in_array('filiere_id', $config['lockedFields'], true)) {
                $config['lockedFields'][] = 'filiere_id';
            }
        }

        if ($groupes->count() === 1) {
            $uniqueGroupe = $groupes->first();
            $config['defaults']['groupe_id'] = (int) $uniqueGroupe->id;
            if (!in_array('groupe_id', $config['lockedFields'], true)) {
                $config['lockedFields'][] = 'groupe_id';
            }
            if ($uniqueGroupe->filiere_id) {
                $config['defaults']['filiere_id'] = (int) $uniqueGroupe->filiere_id;
                if (!in_array('filiere_id', $config['lockedFields'], true)) {
                    $config['lockedFields'][] = 'filiere_id';
                }
            }
        }

        return $config;
    }

    /**
     * Sérialise les champs enrichis attendus par la carte Projet et la colonne Livrables V3.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing([
            'filiere',
            'formateur',
            'sessionFormation',
            'livrables',
            'resources',
            'mobilisationUas.uniteApprentissage.microCompetence.competence',
            'affectationProjets.groupe',
        ]);

        $data = parent::serializeItem($item);

        $data['sessionFormation_titre'] = $item->sessionFormation?->titre;
        $data['formateur_label'] = $item->formateur ? (string) $item->formateur : null;

        $data['affectationProjets_items'] = ($item->affectationProjets ?? collect())
            ->map(static function ($aff) {
                $debut = $aff->date_debut ? Carbon::parse($aff->date_debut) : null;
                $fin = $aff->date_fin ? Carbon::parse($aff->date_fin) : null;

                return [
                    'id' => (int) $aff->id,
                    'groupe_code' => $aff->groupe?->code ?? '—',
                    'date_debut_full' => $debut ? $debut->format('d/m/Y') : '--',
                    'date_fin_full' => $fin ? $fin->format('d/m/Y') : '--',
                    'date_debut_short' => $debut ? $debut->format('d/m') : null,
                    'date_fin_short' => $fin ? $fin->format('d/m') : null,
                    'realisation_url' => '/admin/PkgRealisationProjets/realisationProjets?filter.realisationProjet.affectation_projet_id=' . $aff->id,
                ];
            })
            ->values()
            ->all();

        $data['mobilisationUas_items'] = ($item->mobilisationUas ?? collect())
            ->map(static function ($mob) {
                $ua = $mob->uniteApprentissage;
                $comp = $ua?->microCompetence?->competence;

                return [
                    'id' => (int) $mob->id,
                    'ua_code' => $ua?->code,
                    'ua_nom' => $ua?->nom,
                    'comp_code' => $comp?->code,
                    'comp_nom' => $comp?->nom,
                ];
            })
            ->values()
            ->all();

        $data['resources_items'] = ($item->resources ?? collect())
            ->map(static fn ($res) => [
                'id' => (int) $res->id,
                'nom' => (string) $res->nom,
            ])
            ->values()
            ->all();

        $data['livrables_items'] = ($item->livrables ?? collect())
            ->map(static fn ($liv) => [
                'id' => (int) $liv->id,
                'label' => (string) $liv,
            ])
            ->values()
            ->all();

        return $data;
    }

    /**
     * Retourne la configuration des tâches à générer pour un projet donné.
     */
    public static function getTasksConfig($session): array
    {
        $tasksConfig = [];
        $phasesEval = PhaseEvaluation::pluck('id', 'code')->toArray();
        $phasesProjet = PhaseProjet::orderBy('ordre')->get();

        foreach ($phasesProjet as $phase) {
            switch ($phase->reference) {
                case 'ANALYSE':
                    $tasksConfig[] = [
                        'titre' => 'Création des livrables',
                        'description' => 'Création des livrables du projet',
                        'phase_evaluation_id' => null,
                        'phase_projet_id' => $phase->id,
                    ];
                    break;

                case 'APPRENTISSAGE':
                    $tasksConfig[] = [
                        'type' => 'Tutoriels',
                        'phase_projet_id' => $phase->id,
                    ];
                    break;

                case 'PROTOTYPE':
                    $descriptionPrototype = TextHelper::markdownToRichHtml(optional($session)->description_prototype);
                    $tasksConfig[] = [
                        'titre' => optional($session)->titre_prototype ? 'Prototype : ' . optional($session)->titre_prototype : 'Prototype',
                        'description' => trim(($descriptionPrototype ?? '') . '</br><b>Contraintes</b>' . (optional($session)->contraintes_prototype ?? '')),
                        'phase_evaluation_id' => null,
                        'phase_projet_id' => $phase->id,
                    ];
                    break;

                case 'LIVE_CODING':
                    $tasksConfig[] = [
                        'titre' => 'Live Coding (Prototype)',
                        'description' => 'Validation des compétences via Live Coding sur le prototype.',
                        'phase_evaluation_id' => $phasesEval['N2'] ?? null,
                        'phase_projet_id' => $phase->id,
                    ];
                    break;

                case 'REALISATION':
                    $descriptionProjet = TextHelper::markdownToRichHtml(optional($session)->description_projet);
                    $tasksConfig[] = [
                        'titre' => 'Réalisation',
                        'description' => trim(($descriptionProjet ?? '') . '</br><b>Contraintes</b>' . (optional($session)->contraintes_projet ?? '')),
                        'phase_evaluation_id' => $phasesEval['N3'] ?? null,
                        'phase_projet_id' => $phase->id,
                    ];
                    break;
            }
        }

        return $tasksConfig;
    }

    /**
     * Corrige et assigne les phases de projet aux tâches existantes sans phase définie.
     */
    public function fixPhasesForExistingTasks($projetId): void
    {
        $phases = PhaseProjet::all()->pluck('id', 'reference');
        $phaseEvaluations = PhaseEvaluation::all()->pluck('id', 'code');

        if (isset($phaseEvaluations['N1'], $phases['APPRENTISSAGE'])) {
            Tache::where('projet_id', $projetId)
                ->where('phase_evaluation_id', $phaseEvaluations['N1'])
                ->update(['phase_projet_id' => $phases['APPRENTISSAGE']]);
        }

        if (isset($phaseEvaluations['N2'], $phases['PROTOTYPE'])) {
            Tache::where('projet_id', $projetId)
                ->where('phase_evaluation_id', $phaseEvaluations['N2'])
                ->update(['phase_projet_id' => $phases['PROTOTYPE']]);
        }

        if (isset($phaseEvaluations['N3'], $phases['REALISATION'])) {
            Tache::where('projet_id', $projetId)
                ->where('phase_evaluation_id', $phaseEvaluations['N3'])
                ->update(['phase_projet_id' => $phases['REALISATION']]);
        }

        if (isset($phases['ANALYSE'])) {
            Tache::where('projet_id', $projetId)
                ->whereNull('phase_projet_id')
                ->where('titre', 'like', '%Analyse%')
                ->update(['phase_projet_id' => $phases['ANALYSE']]);
        }

        if (isset($phases['CONCEPTION'])) {
            Tache::where('projet_id', $projetId)
                ->whereNull('phase_projet_id')
                ->where('titre', 'like', '%Conception%')
                ->update(['phase_projet_id' => $phases['CONCEPTION']]);
        }

        if (isset($phases['PRESENTATION'])) {
            Tache::where('projet_id', $projetId)
                ->whereNull('phase_projet_id')
                ->where('titre', 'like', '%Présentation%')
                ->update(['phase_projet_id' => $phases['PRESENTATION']]);
        }
    }

    /**
     * Calcule le barème du projet (somme des notes de ses tâches).
     */
    public function getBareme(int $projetId): float
    {
        $projet = $this->model->find($projetId);

        return $projet ? (float) $projet->taches()->sum('note') : 0.0;
    }
}
