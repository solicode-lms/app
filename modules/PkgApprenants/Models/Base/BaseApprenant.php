<?php
// Gapp v3


namespace Modules\PkgApprenants\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgApprenants\Models\Nationalite;
use Modules\PkgApprenants\Models\NiveauxScolaire;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgApprenants\Models\SousGroupe;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgRealisationTache\Models\CommentaireRealisationTache;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationMicroCompetence;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgApprentissage\Models\RealisationModule;
use Modules\PkgQcm\Models\RealisationQcm;

/**
 * Classe BaseApprenant
 * Cette classe sert de base pour le modèle Apprenant.
 */
class BaseApprenant extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'nationalite',
      //  'niveauxScolaire',
      //  'user'
    ];


    public function __construct(array $attributes = []) {
        parent::__construct($attributes); 
        $this->isOwnedByUser =  false;
        // Colonne dynamique : nom_filiere
        $sql = "SELECT f.nom AS filiere_nom
        FROM apprenants a
        JOIN apprenant_groupe ag ON a.id = ag.apprenant_id
        JOIN groupes g ON ag.groupe_id = g.id
        JOIN filieres f ON g.filiere_id = f.id
        WHERE a.id = apprenants.id
        ORDER BY g.annee_formation_id DESC, g.id DESC
        LIMIT 1";
        static::addDynamicAttribute('nom_filiere', $sql);
        // Colonne dynamique : duree_sans_terminer_tache
        $sql = "SELECT TIMESTAMPDIFF(HOUR, MAX(rt.updated_at), NOW())
        FROM realisation_taches rt
        JOIN realisation_projets rp ON rt.realisation_projet_id = rp.id
        JOIN etat_realisation_taches ert ON rt.etat_realisation_tache_id = ert.id
        JOIN workflow_taches wt ON ert.workflow_tache_id = wt.id
        WHERE rp.apprenant_id = apprenants.id 
          AND wt.code IN ('APPROVED', 'TO_APPROVE','NOT_VALIDATED')";
        static::addDynamicAttribute('duree_sans_terminer_tache', $sql);
        // Colonne dynamique : derniere_activite
        $sql = "SELECT MAX(hrt.created_at)
        FROM historique_realisation_taches hrt
        JOIN realisation_taches rt ON hrt.realisation_tache_id = rt.id
        JOIN realisation_projets rp ON rt.realisation_projet_id = rp.id
        JOIN apprenants a ON rp.apprenant_id = a.id
        JOIN users u ON hrt.user_id = u.id
        WHERE rp.apprenant_id = apprenants.id
          AND u.id = a.user_id";
        static::addDynamicAttribute('derniere_activite', $sql);
        // Colonne dynamique : nombre_realisation_taches_en_cours
        $sql = "SELECT count(*) FROM realisation_taches rt 
        JOIN realisation_projets rp ON rt.realisation_projet_id = rp.id 
        JOIN etat_realisation_taches ert ON rt.etat_realisation_tache_id = ert.id 
        WHERE rp.apprenant_id = apprenants.id AND ert.nom = 'En cours'";
        static::addDynamicAttribute('nombre_realisation_taches_en_cours', $sql);
    }

    
    /**
     * Les attributs remplissables pour le modèle.
     *
     * @var array
     */
    protected $fillable = [
        'nom', 'nom_arab', 'prenom', 'prenom_arab', 'profile_image', 'cin', 'date_naissance', 'sexe', 'nationalite_id', 'lieu_naissance', 'diplome', 'adresse', 'niveaux_scolaire_id', 'tele_num', 'user_id', 'reference', 'matricule', 'date_inscription', 'actif'
    ];

    /**
     * Scopes de contexte système appliqués automatiquement sur le modèle.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $systemContextScopes = [
        [
            'key' => 'annee_formation',
            'column' => 'annee_formation_id',
            'relationPath' => 'groupes',
            'resolver' => 'Modules\\Core\\Services\\ActiveAnneeFormationService::resolveActiveId',
            'autoFilter' => true,
            'autoAssignOnCreate' => false,
            'immutableOnUpdate' => false,
            'hideInFilters' => false,
            'hideInForm' => false,
        ]
    ];
    public $manyToMany = [
        'EquipeProjet' => ['relation' => 'equipeProjets' , "foreign_key" => "equipe_projet_id" ],
        'SousGroupe' => ['relation' => 'sousGroupes' , "foreign_key" => "sous_groupe_id" ],
        'Groupe' => ['relation' => 'groupes' , "foreign_key" => "groupe_id" ]
    ];
    public $manyToOne = [
        'nationalite' => [
            'model' => "Modules\\PkgApprenants\\Models\\Nationalite",
            'relation' => 'nationalite' , 
            "foreign_key" => "nationalite_id", 
            ],
        'niveauxScolaire' => [
            'model' => "Modules\\PkgApprenants\\Models\\NiveauxScolaire",
            'relation' => 'niveauxScolaire' , 
            "foreign_key" => "niveaux_scolaire_id", 
            ],
        'user' => [
            'model' => "Modules\\PkgAutorisation\\Models\\User",
            'relation' => 'user' , 
            "foreign_key" => "user_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour Nationalite.
     *
     * @return BelongsTo
     */
    public function nationalite(): BelongsTo
    {
        return $this->belongsTo(Nationalite::class, 'nationalite_id', 'id');
    }
    /**
     * Relation BelongsTo pour NiveauxScolaire.
     *
     * @return BelongsTo
     */
    public function niveauxScolaire(): BelongsTo
    {
        return $this->belongsTo(NiveauxScolaire::class, 'niveaux_scolaire_id', 'id');
    }
    /**
     * Relation BelongsTo pour User.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Relation ManyToMany pour EquipeProjets.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function equipeProjets()
    {
        return $this->belongsToMany(EquipeProjet::class, 'apprenant_equipe_projet');
    }
    /**
     * Relation ManyToMany pour SousGroupes.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function sousGroupes()
    {
        return $this->belongsToMany(SousGroupe::class, 'apprenant_sous_groupe');
    }
    /**
     * Relation ManyToMany pour Groupes.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function groupes()
    {
        return $this->belongsToMany(Groupe::class, 'apprenant_groupe');
    }

    /**
     * Relation HasMany pour Apprenants.
     *
     * @return HasMany
     */
    public function commentaireRealisationTaches(): HasMany
    {
        return $this->hasMany(CommentaireRealisationTache::class, 'apprenant_id', 'id');
    }
    /**
     * Relation HasMany pour Apprenants.
     *
     * @return HasMany
     */
    public function realisationProjets(): HasMany
    {
        return $this->hasMany(RealisationProjet::class, 'apprenant_id', 'id');
    }
    /**
     * Relation HasMany pour Apprenants.
     *
     * @return HasMany
     */
    public function realisationCompetences(): HasMany
    {
        return $this->hasMany(RealisationCompetence::class, 'apprenant_id', 'id');
    }
    /**
     * Relation HasMany pour Apprenants.
     *
     * @return HasMany
     */
    public function realisationMicroCompetences(): HasMany
    {
        return $this->hasMany(RealisationMicroCompetence::class, 'apprenant_id', 'id');
    }
    /**
     * Relation HasMany pour Apprenants.
     *
     * @return HasMany
     */
    public function presences(): HasMany
    {
        return $this->hasMany(Presence::class, 'apprenant_id', 'id');
    }
    /**
     * Relation HasMany pour Apprenants.
     *
     * @return HasMany
     */
    public function realisationModules(): HasMany
    {
        return $this->hasMany(RealisationModule::class, 'apprenant_id', 'id');
    }
    /**
     * Relation HasMany pour Apprenants.
     *
     * @return HasMany
     */
    public function realisationQcms(): HasMany
    {
        return $this->hasMany(RealisationQcm::class, 'apprenant_id', 'id');
    }



    /**
     * Méthode __toString pour représenter le modèle sous forme de chaîne.
     *
     * @return string
     */
    public function __toString()
    {
        return $this->id ?? "";
    }
}
