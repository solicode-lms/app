<?php

namespace Modules\PkgAutorisation\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultResponsableFormationPermission"
class DefaultResponsableFormationPermission extends Seeder
{
    public static int $order = 1000;

    /**
     * Retourne la cartographie canonique des droits stricts du Responsable de formation (issus de `data-analyse/`).
     *
     * @return array<string, string>
     */
    public static function permissionsMap(): array
    {
        return [
            // Socle & Tableau de bord personnel
            'sysColor' => 'Afficher',
            'profile' => 'Édition sans Ajouter',
            'notification' => 'Lecture',
            'widget' => 'Afficher',
            'sectionWidget' => 'Afficher',
            'widgetUtilisateur' => 'Édition sans Ajouter',

            // Dotation pédagogique Formateurs (gestion complète sans RH)
            'formateur' => 'Édition,initPassword,Extraction',

            // Référentiel & Planification (lecture transversale)
            'anneeFormation' => 'Lecture',
            'filiere' => 'Lecture',
            'module' => 'Lecture',
            'specialite' => 'Lecture',
            'competence' => 'Lecture',
            'microCompetence' => 'Lecture',
            'uniteApprentissage' => 'Lecture',
            'chapitre' => 'Lecture',
            'phaseEvaluation' => 'Lecture',
            'critereEvaluation' => 'Lecture',
            'sessionFormation' => 'Lecture',
            'alignementUa' => 'Lecture',
            'livrableSession' => 'Lecture',

            // Groupes, Apprenants & Assiduité (lecture transversale)
            'groupe' => 'Lecture',
            'apprenant' => 'Lecture',
            'niveauxScolaire' => 'Afficher',
            'nationalite' => 'Afficher',
            'emploiTemp' => 'Lecture',
            'seancePlanning' => 'Lecture',
            'seanceFormation' => 'Lecture',
            'presence' => 'Lecture',

            // Projets, Réalisations & Suivi pédagogique (lecture transversale)
            'natureLivrable' => 'Afficher',
            'projet' => 'Lecture',
            'livrable' => 'Lecture',
            'resource' => 'Lecture',
            'mobilisationUa' => 'Lecture',
            'equipeProjet' => 'Lecture',
            'tache' => 'Lecture',
            'affectationProjet' => 'Lecture,Export',
            'etatsRealisationProjet' => 'Lecture',
            'livrablesRealisation' => 'Lecture',
            'realisationProjet' => 'Lecture',
            'tacheAffectation' => 'Lecture',
            'realisationTache' => 'Lecture',
            'historiqueRealisationTache' => 'Lecture',
            'commentaireRealisationTache' => 'Lecture',
            'etatRealisationTache' => 'Afficher',
            'workflowTache' => 'Afficher',
            'suiviAccompagnement' => 'Lecture',

            // Apprentissage, QCM & Audit / PV d'EFM
            'qcm' => 'Lecture',
            'realisationQcm' => 'Lecture',
            'realisationChapitre' => 'Lecture',
            'realisationUa' => 'Lecture',
            'realisationUaPrototype' => 'Lecture',
            'realisationUaProjet' => 'Lecture',
            'realisationMicroCompetence' => 'Lecture',
            'realisationCompetence' => 'Lecture',
            'realisationModule' => 'Lecture',
            'etatRealisationChapitre' => 'Afficher',
            'etatRealisationUa' => 'Afficher',
            'etatRealisationMicroCompetence' => 'Afficher',
            'bordereauxOfficiel' => 'Lecture,Export',
        ];
    }

    /**
     * Retourne la liste complète des noms de permissions attendues pour le Responsable de formation.
     *
     * @return array<int, string>
     */
    public static function resolvePermissionNames(): array
    {
        $featurePermissions = [
            'Afficher' => ['show', 'getData'],
            'Lecture' => ['index', 'show', 'getData'],
            'Édition sans Ajouter' => ['index', 'show', 'edit', 'update', 'dataCalcul', 'getData'],
            'Édition' => ['index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'dataCalcul', 'getData'],
            'Extraction' => ['import', 'export'],
            'Export' => ['export'],
            'initPassword' => ['initPassword'],
        ];

        $names = [];
        foreach (self::permissionsMap() as $model => $accessTypes) {
            foreach (explode(',', $accessTypes) as $type) {
                $actions = $featurePermissions[trim($type)] ?? [];
                foreach ($actions as $action) {
                    $names[] = "{$action}-{$model}";
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Synchronise les permissions Spatie du rôle `responsable-formation`.
     */
    public static function syncPermissionsForRole(Role $role): int
    {
        // Garantit l'existence des permissions PV d'EFM (`BordereauxOfficiel`) si pas encore seedées
        foreach (['index-bordereauxOfficiel', 'show-bordereauxOfficiel', 'getData-bordereauxOfficiel', 'export-bordereauxOfficiel'] as $permName) {
            Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
        }

        $wantedLower = array_map('strtolower', self::resolvePermissionNames());
        $wantedSet = array_flip($wantedLower);

        $permissionsToSync = Permission::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name', 'guard_name'])
            ->filter(static fn (Permission $p): bool => isset($wantedSet[strtolower((string) $p->name)]))
            ->values();

        $role->syncPermissions($permissionsToSync);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $permissionsToSync->count();
    }

    public function run(): void
    {
        $role = Role::firstOrCreate(
            ['name' => Role::RESPONSABLE_FORMATION_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::RESPONSABLE_FORMATION_ROLE]
        );

        $count = self::syncPermissionsForRole($role);

        if ($this->command) {
            $this->command->info("Permissions synchronisées pour le rôle \"responsable-formation\" ({$count}).");
        }
    }
}
