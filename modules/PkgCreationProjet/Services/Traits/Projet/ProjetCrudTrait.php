<?php

namespace Modules\PkgCreationProjet\Services\Traits\Projet;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgSessions\Models\SessionFormation;

trait ProjetCrudTrait
{
    /**
     * Initialise une nouvelle instance avec des valeurs par défaut.
     *
     * @param  array  $data
     * @return mixed
     */
    public function createInstance(array $data = [])
    {
        $projet = parent::createInstance($data);
        $projet->ordre ??= 1;

        // Pré-remplir le groupe et la filière uniquement si le formateur n'a qu'un seul groupe
        $user = \Illuminate\Support\Facades\Auth::user();
        if ($user) {
            $paramService = app(\Modules\Core\Services\UserPackageParametreService::class);
            $params = $paramService->getParametres((int) $user->id, 'PkgCreationProjet');
            if (array_key_exists('is_auto_insert_chapitres', $params)) {
                $projet->is_auto_insert_chapitres = (bool) $params['is_auto_insert_chapitres'];
            }
            if (array_key_exists('is_auto_calcule_note_realisation', $params)) {
                $projet->is_auto_calcule_note_realisation = (bool) $params['is_auto_calcule_note_realisation'];
            }

            if ($user->hasRole('formateur') && (!method_exists($user, 'hasRole') || !$user->hasRole('root'))) {
                $activeAnneeId = \Modules\Core\Services\ActiveAnneeFormationService::resolveActiveId();
                $formateur = \Modules\PkgFormation\Models\Formateur::with(['groupes' => function ($q) use ($activeAnneeId): void {
                        if ($activeAnneeId !== null) {
                            $q->where('annee_formation_id', $activeAnneeId);
                        }
                    }])
                    ->where('user_id', $user->id)
                    ->first();
                if ($formateur && $formateur->groupes->count() === 1) {
                    $uniqueGroupe = $formateur->groupes->first();
                    $projet->groupe_id = $uniqueGroupe->id;
                    if ($uniqueGroupe->filiere_id) {
                        $projet->filiere_id = $uniqueGroupe->filiere_id;
                    }
                }
            }
        }

        return $projet;
    }

    /**
     * Applique les règles métier avant la création.
     *
     * @param  array  $data  Les données passées par référence.
     * @return void
     *
     * @throws BlException
     */
    public function beforeCreateRules(array &$data)
    {
        // Insertion en tête : le nouveau projet prend l'ordre 1 (si la colonne existe)
        // Le framework (CrudCreateTrait + OrdreTraite) décalera automatiquement les autres projets
        if ($this->hasOrdreColumn()) {
            $data['ordre'] = (isset($data['ordre']) && $data['ordre'] !== '' && $data['ordre'] !== null)
                ? (int) $data['ordre']
                : 1;
        }

        // Garde workflow de validation de la SessionFormation (V1 obligatoire + seuil formateur)
        if (!empty($data['session_formation_id'])) {
            $sessionFormation = SessionFormation::find((int) $data['session_formation_id']);
            if ($sessionFormation) {
                app(\Modules\PkgSessions\Services\GroupeSessionSuiviService::class)
                    ->assertSessionCanBeAssigned($sessionFormation, \Illuminate\Support\Facades\Auth::user());
            }
        }

        // Si formateur_id n'est pas spécifié, résolution stateless depuis l'utilisateur connecté
        if (empty($data['formateur_id'])) {
            $formateurId = session('formateur_id')
                ?: (\Illuminate\Support\Facades\Auth::id()
                    ? \Modules\PkgFormation\Models\Formateur::where('user_id', \Illuminate\Support\Facades\Auth::id())->value('id')
                    : null);
            if ($formateurId) {
                $data['formateur_id'] = $formateurId;
            }
        }
    }

    /**
     * Exécute les actions nécessaires après la création d'un projet.
     *
     * Cette méthode orchestre l'initialisation du projet :
     * - Importation des compétences (mobilisations UA) depuis la session.
     * - Création automatique de l'arbre des tâches (Analyse, Tutos, Prototype, etc.).
     * - Ajout des livrables par défaut.
     *
     * @param  mixed  $projet  Le projet fraîchement créé.
     * @return void
     */
    public function afterCreateRules($projet)
    {
        if (! $projet || ! $projet->id) {
            return;
        }

        if ($projet->session_formation_id) {
            $session = SessionFormation::with([
                'alignementUas.uniteApprentissage.critereEvaluations.phaseEvaluation',
                'alignementUas.uniteApprentissage.chapitres',
            ])->find($projet->session_formation_id);

            if ($session) {
                // Utilisation des méthodes via ProjetRelationsTrait qui est utilisé dans le service pas le trait
                // Important : Comme ce Trait sera utilisé dans ProjetService, $this aura accès
                // aux méthodes de ProjetRelationsTrait si elles sont aussi utilisées dans le Service.
                $this->initializeProjectStructure($projet, $session);
            }
        }

        // 🔹 Ajout des livrables par défaut via ProjetActionsTrait
        // 🔹 Ajout des livrables par défaut via ProjetActionsTrait
        $this->addDefaultLivrables($projet);

        // 🔹 Règle de Sécurité : Réordonnancement global
        // Garantit que l'ordre des tâches respecte l'ordre des phases (ex: Analyse < Apprentissage)
        $this->reorderTasksByPhase($projet->id);

        // Enregistre les préférences de création du formateur pour PkgCreationProjet
        $userId = \Illuminate\Support\Facades\Auth::id();
        if ($userId) {
            app(\Modules\Core\Services\UserPackageParametreService::class)->setParametres(
                (int) $userId,
                'PkgCreationProjet',
                [
                    'is_auto_insert_chapitres' => (bool) $projet->is_auto_insert_chapitres,
                    'is_auto_calcule_note_realisation' => (bool) $projet->is_auto_calcule_note_realisation,
                ]
            );
        }
    }

    /**
     * Réordonne toutes les tâches d'un projet en fonction de l'ordre de leur phase.
     */
    public function reorderTasksByPhase(int $projetId): void
    {
        $taches = \Modules\PkgCreationTache\Models\Tache::where('projet_id', $projetId)
            ->join('phase_projets', 'taches.phase_projet_id', '=', 'phase_projets.id')
            ->leftJoin('chapitres', 'taches.chapitre_id', '=', 'chapitres.id')
            ->orderBy('phase_projets.ordre', 'asc')
            ->orderByRaw('CASE WHEN chapitres.etape IS NOT NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('chapitres.etape', 'asc')
            ->orderBy('chapitres.ordre', 'asc')
            ->orderBy('taches.ordre', 'asc')
            ->orderBy('taches.id', 'asc')
            ->select('taches.*')
            ->get();

        $ordre = 1;
        foreach ($taches as $tache) {
            if ($tache->ordre !== $ordre || $tache->priorite !== $ordre) {
                $tache->ordre = $ordre;
                $tache->priorite = $ordre;
                $tache->saveQuietly();
            }
            $ordre++;
        }
    }

    /**
     * Vérifie les règles métier avant la suppression d'un projet.
     *
     * Empêche la suppression si le projet est déjà affecté à des groupes
     * pour garantir l'intégrité des données historiques.
     *
     * @param  mixed  $projet  Le projet à supprimer.
     * @return void
     *
     * @throws BlException Si le projet a des affectations actives.
     */
    public function beforeDeleteRules($projet)
    {
        // Vérification des affectations liées au projet
        $affectations = $projet->affectationProjets()->count();

        if ($affectations > 0) {
            throw new BlException("Impossible de supprimer ce projet :\nil est encore affecté à un ou plusieurs groupes.\nSupprimez d'abord les affectations avant de supprimer le projet.");
        }
    }

    /**
     * Vérifie les règles métier avant la mise à jour d'un projet.
     *
     * Interdit la modification de la session de formation une fois
     * que celle-ci a été définie lors de la création.
     *
     * @param  array     $projet  Les données du projet à mettre à jour.
     * @param  int|null  $id      L'identifiant du projet (passé par executeRules).
     * @return void
     *
     * @throws BlException Si on tente de changer la session de formation, filière ou groupe.
     */
    public function beforeUpdateRules($projet, ?int $id = null)
    {
        // Empêcher la modification de la filière, du groupe et de la session de formation
        $original = $this->model->find($id ?? ($projet['id'] ?? null));
        
        if ($original) {
            if (array_key_exists('session_formation_id', $projet) && $projet['session_formation_id'] === '') {
                $projet['session_formation_id'] = null;
            }

            $champsProteges = [
                'session_formation_id' => 'La session de formation',
                'filiere_id' => 'La filière',
                'groupe_id' => 'Le groupe',
            ];
            
            foreach ($champsProteges as $champ => $libelle) {
                if (array_key_exists($champ, $projet)) {
                    $incoming = $projet[$champ] === '' ? null : $projet[$champ];
                    $existing = $original->{$champ} === '' ? null : $original->{$champ};
                    if ((string) ($existing ?? '') !== (string) ($incoming ?? '')) {
                        throw new BlException("$libelle ne peut pas être modifiée une fois le projet créé.");
                    }
                }
            }
        }
    }
}
