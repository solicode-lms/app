<?php
// Gapp v3



namespace Modules\PkgAutorisation\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;

/**
 * Service de base généré par Gapp pour l'entité User.
 *
 * @gapp-version V3
 */
class BaseUserService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour User.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'name',
        'email',
        'email_verified_at',
        'password',
        'must_change_password',
        'remember_token',
        'reference',
    ];

    protected array $index_with_relations = ['roles'];
    protected array $manyToManyFields = ['roles'];
    protected array $booleanFields = ['must_change_password'];
    protected array $dateTimeFields = ['email_verified_at'];
    protected array $manyToManyMeta = ['roles' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
        'email',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
        'email' => 'string',
    ];

    /**
     * Constructeur de BaseUserService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new User());
        $this->title = __('PkgAutorisation::user.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(User $user, int $limit = 10): array
    {
        $apprenantsCount = $user->apprenants()->toBase()->count();
        $apprenantsPreview = $user->apprenants()
            ->with(['equipeProjets:id,nom', 'sousGroupes:id,nom', 'groupes:id,code'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'nom', 'nom_arab', 'prenom', 'prenom_arab', 'profile_image', 'cin', 'date_naissance', 'sexe', 'nationalite_id', 'lieu_naissance', 'diplome', 'adresse', 'niveaux_scolaire_id', 'tele_num', 'user_id', 'reference', 'matricule', 'date_inscription', 'actif'])
            ->map(static fn ($apprenant) => [
                'id' => $apprenant->id,
                'nom' => $apprenant->nom,
                'nom_arab' => $apprenant->nom_arab,
                'prenom' => $apprenant->prenom,
                'prenom_arab' => $apprenant->prenom_arab,
                'profile_image' => $apprenant->profile_image,
                'cin' => $apprenant->cin,
                'sexe' => $apprenant->sexe,
                'lieu_naissance' => $apprenant->lieu_naissance,
                'diplome' => $apprenant->diplome,
                'adresse' => $apprenant->adresse,
                'tele_num' => $apprenant->tele_num,
                'reference' => $apprenant->reference,
                'matricule' => $apprenant->matricule,
                'actif' => (bool) $apprenant->actif,
                'date_naissance' => $apprenant->date_naissance
                    ? Carbon::parse($apprenant->date_naissance)->format('Y-m-d H:i')
                    : null,
                'date_inscription' => $apprenant->date_inscription
                    ? Carbon::parse($apprenant->date_inscription)->format('Y-m-d H:i')
                    : null,
                'equipeProjets' => $apprenant->equipeProjets->pluck('nom')->values()->all(),
                'sousGroupes' => $apprenant->sousGroupes->pluck('nom')->values()->all(),
                'groupes' => $apprenant->groupes->pluck('code')->values()->all(),
            ])
            ->values()
            ->all();

        $formateursCount = $user->formateurs()->toBase()->count();
        $formateursPreview = $user->formateurs()
            ->with(['specialites:id,nom', 'groupes:id,code'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'matricule', 'nom', 'prenom', 'prenom_arab', 'nom_arab', 'email', 'tele_num', 'adresse', 'diplome', 'echelle', 'echelon', 'profile_image', 'user_id', 'reference'])
            ->map(static fn ($formateur) => [
                'id' => $formateur->id,
                'matricule' => $formateur->matricule,
                'nom' => $formateur->nom,
                'prenom' => $formateur->prenom,
                'prenom_arab' => $formateur->prenom_arab,
                'nom_arab' => $formateur->nom_arab,
                'email' => $formateur->email,
                'tele_num' => $formateur->tele_num,
                'adresse' => $formateur->adresse,
                'diplome' => $formateur->diplome,
                'echelle' => $formateur->echelle,
                'echelon' => $formateur->echelon,
                'profile_image' => $formateur->profile_image,
                'reference' => $formateur->reference,
                'specialites' => $formateur->specialites->pluck('nom')->values()->all(),
                'groupes' => $formateur->groupes->pluck('code')->values()->all(),
            ])
            ->values()
            ->all();

        $genereParBordereauxOfficielsCount = $user->genereParBordereauxOfficiels()->toBase()->count();
        $genereParBordereauxOfficielsPreview = $user->genereParBordereauxOfficiels()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'module_id', 'groupe_id', 'annee_formation_id', 'nb_apprenants', 'taux_conformite_calcul', 'statut', 'date_scellement', 'hash_signature', 'genere_par_user_id'])
            ->map(static fn ($bordereauxOfficiel) => [
                'id' => $bordereauxOfficiel->id,
                'reference' => $bordereauxOfficiel->reference,
                'nb_apprenants' => $bordereauxOfficiel->nb_apprenants,
                'taux_conformite_calcul' => $bordereauxOfficiel->taux_conformite_calcul,
                'statut' => $bordereauxOfficiel->statut,
                'hash_signature' => $bordereauxOfficiel->hash_signature,
                'date_scellement' => $bordereauxOfficiel->date_scellement
                    ? Carbon::parse($bordereauxOfficiel->date_scellement)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $evaluateursCount = $user->evaluateurs()->toBase()->count();
        $evaluateursPreview = $user->evaluateurs()
            ->with(['affectationProjets:id,id'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'nom', 'prenom', 'email', 'organism', 'telephone', 'user_id', 'reference'])
            ->map(static fn ($evaluateur) => [
                'id' => $evaluateur->id,
                'nom' => $evaluateur->nom,
                'prenom' => $evaluateur->prenom,
                'email' => $evaluateur->email,
                'organism' => $evaluateur->organism,
                'telephone' => $evaluateur->telephone,
                'reference' => $evaluateur->reference,
                'affectationProjets' => $evaluateur->affectationProjets->pluck('id')->values()->all(),
            ])
            ->values()
            ->all();

        $profilesCount = $user->profiles()->toBase()->count();
        $profilesPreview = $user->profiles()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'user_id', 'phone', 'address', 'profile_picture', 'bio'])
            ->map(static fn ($profile) => [
                'id' => $profile->id,
                'phone' => $profile->phone,
                'address' => $profile->address,
                'profile_picture' => $profile->profile_picture,
                'bio' => $profile->bio,
            ])
            ->values()
            ->all();

        $historiqueRealisationTachesCount = $user->historiqueRealisationTaches()->toBase()->count();
        $historiqueRealisationTachesPreview = $user->historiqueRealisationTaches()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'changement', 'dateModification', 'realisation_tache_id', 'user_id', 'reference', 'isFeedback'])
            ->map(static fn ($historiqueRealisationTache) => [
                'id' => $historiqueRealisationTache->id,
                'changement' => $historiqueRealisationTache->changement,
                'reference' => $historiqueRealisationTache->reference,
                'isFeedback' => (bool) $historiqueRealisationTache->isFeedback,
                'dateModification' => $historiqueRealisationTache->dateModification
                    ? Carbon::parse($historiqueRealisationTache->dateModification)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $notificationsCount = $user->notifications()->toBase()->count();
        $notificationsPreview = $user->notifications()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'title', 'type', 'message', 'sent_at', 'is_read', 'user_id', 'data'])
            ->map(static fn ($notification) => [
                'id' => $notification->id,
                'title' => $notification->title,
                'type' => $notification->type,
                'message' => $notification->message,
                'data' => $notification->data,
                'is_read' => (bool) $notification->is_read,
                'sent_at' => $notification->sent_at
                    ? Carbon::parse($notification->sent_at)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $userModelFiltersCount = $user->userModelFilters()->toBase()->count();
        $userModelFiltersPreview = $user->userModelFilters()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'user_id', 'model_name', 'context_key', 'filters'])
            ->map(static fn ($userModelFilter) => [
                'id' => $userModelFilter->id,
                'model_name' => $userModelFilter->model_name,
                'context_key' => $userModelFilter->context_key,
                'filters' => $userModelFilter->filters,
            ])
            ->values()
            ->all();

        $widgetUtilisateursCount = $user->widgetUtilisateurs()->toBase()->count();
        $widgetUtilisateursPreview = $user->widgetUtilisateurs()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'user_id', 'widget_id', 'titre', 'sous_titre', 'visible', 'is_expanded', 'parametres'])
            ->map(static fn ($widgetUtilisateur) => [
                'id' => $widgetUtilisateur->id,
                'ordre' => $widgetUtilisateur->ordre,
                'titre' => $widgetUtilisateur->titre,
                'sous_titre' => $widgetUtilisateur->sous_titre,
                'parametres' => $widgetUtilisateur->parametres,
                'visible' => (bool) $widgetUtilisateur->visible,
                'is_expanded' => (bool) $widgetUtilisateur->is_expanded,
            ])
            ->values()
            ->all();

        $updatedByGroupeDashboardConfigsCount = $user->updatedByGroupeDashboardConfigs()->toBase()->count();
        $updatedByGroupeDashboardConfigsPreview = $user->updatedByGroupeDashboardConfigs()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'groupe_id', 'projet_actif_id', 'updated_by_user_id'])
            ->map(static fn ($groupeDashboardConfig) => [
                'id' => $groupeDashboardConfig->id,
            ])
            ->values()
            ->all();

        $updatedByGroupeDashboardWidgetsCount = $user->updatedByGroupeDashboardWidgets()->toBase()->count();
        $updatedByGroupeDashboardWidgetsPreview = $user->updatedByGroupeDashboardWidgets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'groupe_id', 'widget_id', 'is_active', 'is_obligatoire', 'updated_by_user_id'])
            ->map(static fn ($groupeDashboardWidget) => [
                'id' => $groupeDashboardWidget->id,
                'is_active' => (bool) $groupeDashboardWidget->is_active,
                'is_obligatoire' => (bool) $groupeDashboardWidget->is_obligatoire,
            ])
            ->values()
            ->all();

        $userPackageParametresCount = $user->userPackageParametres()->toBase()->count();
        $userPackageParametresPreview = $user->userPackageParametres()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'user_id', 'package', 'parametres'])
            ->map(static fn ($userPackageParametre) => [
                'id' => $userPackageParametre->id,
                'package' => $userPackageParametre->package,
                'parametres' => $userPackageParametre->parametres,
            ])
            ->values()
            ->all();

        return [
            'apprenants_count' => $apprenantsCount,
            'apprenants_preview' => $apprenantsPreview,
            'formateurs_count' => $formateursCount,
            'formateurs_preview' => $formateursPreview,
            'genereParBordereauxOfficiels_count' => $genereParBordereauxOfficielsCount,
            'genereParBordereauxOfficiels_preview' => $genereParBordereauxOfficielsPreview,
            'evaluateurs_count' => $evaluateursCount,
            'evaluateurs_preview' => $evaluateursPreview,
            'profiles_count' => $profilesCount,
            'profiles_preview' => $profilesPreview,
            'historiqueRealisationTaches_count' => $historiqueRealisationTachesCount,
            'historiqueRealisationTaches_preview' => $historiqueRealisationTachesPreview,
            'notifications_count' => $notificationsCount,
            'notifications_preview' => $notificationsPreview,
            'userModelFilters_count' => $userModelFiltersCount,
            'userModelFilters_preview' => $userModelFiltersPreview,
            'widgetUtilisateurs_count' => $widgetUtilisateursCount,
            'widgetUtilisateurs_preview' => $widgetUtilisateursPreview,
            'updatedByGroupeDashboardConfigs_count' => $updatedByGroupeDashboardConfigsCount,
            'updatedByGroupeDashboardConfigs_preview' => $updatedByGroupeDashboardConfigsPreview,
            'updatedByGroupeDashboardWidgets_count' => $updatedByGroupeDashboardWidgetsCount,
            'updatedByGroupeDashboardWidgets_preview' => $updatedByGroupeDashboardWidgetsPreview,
            'userPackageParametres_count' => $userPackageParametresCount,
            'userPackageParametres_preview' => $userPackageParametresPreview,
        ];
    }

    public function initPassword(int $userId)
    {
        $user = $this->find($userId);
        if (!$user) {
            return false;
        }
        $value = $user->save();
        $this->pushServiceMessage('info', 'Traitement', 'Résultat du traitement');
        return $value;
    }
}
