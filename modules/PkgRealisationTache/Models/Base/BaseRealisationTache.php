<?php
// Gapp v3


namespace Modules\PkgRealisationTache\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgEvaluateurs\Models\EvaluationRealisationTache;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgApprentissage\Models\RealisationChapitre;
use Modules\PkgRealisationTache\Models\CommentaireRealisationTache;
use Modules\PkgApprentissage\Models\RealisationUaProjet;
use Modules\PkgApprentissage\Models\RealisationUaPrototype;
use Modules\PkgRealisationTache\Models\LiveCoding;
use Modules\PkgAbsences\Models\PresenceTacheAbsence;
use Modules\PkgRealisationTache\Models\RevisionTache;
use Modules\PkgTableauBord\Models\SuiviAccompagnement;

/**
 * Classe BaseRealisationTache
 * Cette classe sert de base pour le modèle RealisationTache.
 */
class BaseRealisationTache extends BaseModel
{
    use HasFactory, HasDynamicContext, OwnedByUser;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'tache',
      //  'etatRealisationTache',
      //  'realisationProjet',
      //  'tacheAffectation'
    ];


    public function __construct(array $attributes = []) {
        parent::__construct($attributes); 
        $this->isOwnedByUser =  true;
        $this->ownerRelationPath = "RealisationProjet.AffectationProjet.Projet.Formateur.user,RealisationProjet.Apprenant.user";
        // Colonne dynamique : projet_title
        $sql = "SELECT p.titre
        FROM realisation_projets rp
        JOIN affectation_projets ap ON ap.id = rp.affectation_projet_id
        JOIN projets p ON p.id = ap.projet_id
        WHERE rp.id = realisation_taches.realisation_projet_id";
        static::addDynamicAttribute('projet_title', $sql);
        // Colonne dynamique : nom_prenom_apprenant
        $sql = "SELECT CONCAT(a.nom, ' ', a.prenom)
        FROM realisation_projets rp
        JOIN apprenants a ON a.id = rp.apprenant_id
        WHERE rp.id = realisation_taches.realisation_projet_id";
        static::addDynamicAttribute('nom_prenom_apprenant', $sql);
        // Colonne dynamique : nombre_livrables
        $sql = "SELECT COUNT(*) 
        FROM livrables_realisations lr
        JOIN livrables l ON l.id = lr.livrable_id
        JOIN livrable_tache lt ON lt.livrable_id = l.id
        WHERE lt.tache_id = realisation_taches.tache_id
        AND lr.realisation_projet_id = realisation_taches.realisation_projet_id";
        static::addDynamicAttribute('nombre_livrables', $sql);
        // Colonne dynamique : travail_a_faire
        $sql = "SELECT t.description
        FROM taches t
        WHERE t.id = realisation_taches.tache_id";
        static::addDynamicAttribute('travail_a_faire', $sql);
        // Colonne dynamique : deadline
        $sql = "SELECT t.dateFin
        FROM taches t
        WHERE t.id = realisation_taches.tache_id";
        static::addDynamicAttribute('deadline', $sql);
    }

    
    /**
     * Les attributs remplissables pour le modèle.
     *
     * @var array
     */
    protected $fillable = [
        'tache_id', 'etat_realisation_tache_id', 'realisation_projet_id', 'dateDebut', 'dateFin', 'remarque_evaluateur', 'note', 'is_live_coding', 'cache_nombre_revisions', 'cache_date_entree_file', 'remarques_formateur', 'cache_date_debut_live_coding', 'remarques_apprenant', 'cache_delai_attente_minutes', 'cache_session_live_coding_id', 'tache_affectation_id', 'reference'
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
            'relationPath' => 'realisationProjet.affectationProjet',
            'resolver' => 'Modules\\Core\\Services\\ActiveAnneeFormationService::resolveActiveId',
            'autoFilter' => true,
            'autoAssignOnCreate' => false,
            'immutableOnUpdate' => false,
            'hideInFilters' => false,
            'hideInForm' => false,
        ]
    ];
    public $manyToOne = [
        'tache' => [
            'model' => "Modules\\PkgCreationTache\\Models\\Tache",
            'relation' => 'tache' , 
            "foreign_key" => "tache_id", 
            "sortByPath" => "priorite"
            ],
        'etatRealisationTache' => [
            'model' => "Modules\\PkgRealisationTache\\Models\\EtatRealisationTache",
            'relation' => 'etatRealisationTache' , 
            "foreign_key" => "etat_realisation_tache_id", 
            "sortByPath" => "etatRealisationTache.workflowTache.ordre"
            ],
        'realisationProjet' => [
            'model' => "Modules\\PkgRealisationProjets\\Models\\RealisationProjet",
            'relation' => 'realisationProjet' , 
            "foreign_key" => "realisation_projet_id", 
            ],
        'tacheAffectation' => [
            'model' => "Modules\\PkgRealisationTache\\Models\\TacheAffectation",
            'relation' => 'tacheAffectation' , 
            "foreign_key" => "tache_affectation_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour Tache.
     *
     * @return BelongsTo
     */
    public function tache(): BelongsTo
    {
        return $this->belongsTo(Tache::class, 'tache_id', 'id');
    }
    /**
     * Relation BelongsTo pour EtatRealisationTache.
     *
     * @return BelongsTo
     */
    public function etatRealisationTache(): BelongsTo
    {
        return $this->belongsTo(EtatRealisationTache::class, 'etat_realisation_tache_id', 'id');
    }
    /**
     * Relation BelongsTo pour RealisationProjet.
     *
     * @return BelongsTo
     */
    public function realisationProjet(): BelongsTo
    {
        return $this->belongsTo(RealisationProjet::class, 'realisation_projet_id', 'id');
    }
    /**
     * Relation BelongsTo pour TacheAffectation.
     *
     * @return BelongsTo
     */
    public function tacheAffectation(): BelongsTo
    {
        return $this->belongsTo(TacheAffectation::class, 'tache_affectation_id', 'id');
    }


    /**
     * Relation HasMany pour RealisationTaches.
     *
     * @return HasMany
     */
    public function evaluationRealisationTaches(): HasMany
    {
        return $this->hasMany(EvaluationRealisationTache::class, 'realisation_tache_id', 'id');
    }
    /**
     * Relation HasMany pour RealisationTaches.
     *
     * @return HasMany
     */
    public function historiqueRealisationTaches(): HasMany
    {
        return $this->hasMany(HistoriqueRealisationTache::class, 'realisation_tache_id', 'id');
    }
    /**
     * Relation HasMany pour RealisationTaches.
     *
     * @return HasMany
     */
    public function realisationChapitres(): HasMany
    {
        return $this->hasMany(RealisationChapitre::class, 'realisation_tache_id', 'id');
    }
    /**
     * Relation HasMany pour RealisationTaches.
     *
     * @return HasMany
     */
    public function commentaireRealisationTaches(): HasMany
    {
        return $this->hasMany(CommentaireRealisationTache::class, 'realisation_tache_id', 'id');
    }
    /**
     * Relation HasMany pour RealisationTaches.
     *
     * @return HasMany
     */
    public function realisationUaProjets(): HasMany
    {
        return $this->hasMany(RealisationUaProjet::class, 'realisation_tache_id', 'id');
    }
    /**
     * Relation HasMany pour RealisationTaches.
     *
     * @return HasMany
     */
    public function realisationUaPrototypes(): HasMany
    {
        return $this->hasMany(RealisationUaPrototype::class, 'realisation_tache_id', 'id');
    }
    /**
     * Relation HasMany pour RealisationTaches.
     *
     * @return HasMany
     */
    public function liveCodings(): HasMany
    {
        return $this->hasMany(LiveCoding::class, 'realisation_tache_id', 'id');
    }
    /**
     * Relation HasMany pour RealisationTaches.
     *
     * @return HasMany
     */
    public function presenceTacheAbsences(): HasMany
    {
        return $this->hasMany(PresenceTacheAbsence::class, 'realisation_tache_id', 'id');
    }
    /**
     * Relation HasMany pour RealisationTaches.
     *
     * @return HasMany
     */
    public function revisionTaches(): HasMany
    {
        return $this->hasMany(RevisionTache::class, 'realisation_tache_id', 'id');
    }
    /**
     * Relation HasMany pour RealisationTaches.
     *
     * @return HasMany
     */
    public function suiviAccompagnements(): HasMany
    {
        return $this->hasMany(SuiviAccompagnement::class, 'realisation_tache_id', 'id');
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
