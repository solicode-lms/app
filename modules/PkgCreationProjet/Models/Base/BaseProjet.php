<?php
// Gapp v3


namespace Modules\PkgCreationProjet\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgCreationProjet\Models\MobilisationUa;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgWidgets\Models\GroupeDashboardConfig;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\Resource;

/**
 * Classe BaseProjet
 * Cette classe sert de base pour le modèle Projet.
 */
class BaseProjet extends BaseModel
{
    use HasFactory, HasDynamicContext, OwnedByUser;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'filiere',
      //  'groupe',
      //  'sessionFormation',
      //  'formateur'
    ];


    public function __construct(array $attributes = []) {
        parent::__construct($attributes); 
        $this->isOwnedByUser =  true;
        $this->ownerRelationPath = "formateur.user";
    }

    
    /**
     * Les attributs remplissables pour le modèle.
     *
     * @var array
     */
    protected $fillable = [
        'filiere_id', 'ordre', 'groupe_id', 'session_formation_id', 'titre', 'travail_a_faire', 'critere_de_travail', 'formateur_id', 'description', 'reference', 'is_auto_insert_chapitres', 'is_auto_calcule_note_realisation', 'is_session_formation'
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
            'relationPath' => 'groupe',
            'resolver' => 'Modules\\Core\\Services\\ActiveAnneeFormationService::resolveActiveId',
            'autoFilter' => true,
            'autoAssignOnCreate' => false,
            'immutableOnUpdate' => false,
            'hideInFilters' => false,
            'hideInForm' => false,
        ]
    ];
    public $manyToOne = [
        'filiere' => [
            'model' => "Modules\\PkgFormation\\Models\\Filiere",
            'relation' => 'filiere' , 
            "foreign_key" => "filiere_id", 
            ],
        'groupe' => [
            'model' => "Modules\\PkgApprenants\\Models\\Groupe",
            'relation' => 'groupe' , 
            "foreign_key" => "groupe_id", 
            ],
        'sessionFormation' => [
            'model' => "Modules\\PkgSessions\\Models\\SessionFormation",
            'relation' => 'sessionFormation' , 
            "foreign_key" => "session_formation_id", 
            ],
        'formateur' => [
            'model' => "Modules\\PkgFormation\\Models\\Formateur",
            'relation' => 'formateur' , 
            "foreign_key" => "formateur_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour Filiere.
     *
     * @return BelongsTo
     */
    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class, 'filiere_id', 'id');
    }
    /**
     * Relation BelongsTo pour Groupe.
     *
     * @return BelongsTo
     */
    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class, 'groupe_id', 'id');
    }
    /**
     * Relation BelongsTo pour SessionFormation.
     *
     * @return BelongsTo
     */
    public function sessionFormation(): BelongsTo
    {
        return $this->belongsTo(SessionFormation::class, 'session_formation_id', 'id');
    }
    /**
     * Relation BelongsTo pour Formateur.
     *
     * @return BelongsTo
     */
    public function formateur(): BelongsTo
    {
        return $this->belongsTo(Formateur::class, 'formateur_id', 'id');
    }


    /**
     * Relation HasMany pour Projets.
     *
     * @return HasMany
     */
    public function affectationProjets(): HasMany
    {
        return $this->hasMany(AffectationProjet::class, 'projet_id', 'id');
    }
    /**
     * Relation HasMany pour Projets.
     *
     * @return HasMany
     */
    public function mobilisationUas(): HasMany
    {
        return $this->hasMany(MobilisationUa::class, 'projet_id', 'id');
    }
    /**
     * Relation HasMany pour Projets.
     *
     * @return HasMany
     */
    public function equipeProjets(): HasMany
    {
        return $this->hasMany(EquipeProjet::class, 'projet_id', 'id');
    }
    /**
     * Relation HasMany pour Projets.
     *
     * @return HasMany
     */
    public function taches(): HasMany
    {
        return $this->hasMany(Tache::class, 'projet_id', 'id');
    }
    /**
     * Relation HasMany pour Projets.
     *
     * @return HasMany
     */
    public function projetActifIdGroupeDashboardConfigs(): HasMany
    {
        return $this->hasMany(GroupeDashboardConfig::class, 'projet_actif_id', 'id');
    }
    /**
     * Relation HasMany pour Projets.
     *
     * @return HasMany
     */
    public function livrables(): HasMany
    {
        return $this->hasMany(Livrable::class, 'projet_id', 'id');
    }
    /**
     * Relation HasMany pour Projets.
     *
     * @return HasMany
     */
    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class, 'projet_id', 'id');
    }
    /**
     * Relation HasMany pour Projets.
     *
     * @return HasMany
     */
    public function projetOrigineNoteIdTaches(): HasMany
    {
        return $this->hasMany(Tache::class, 'projet_origine_note_id', 'id');
    }



    /**
     * Méthode __toString pour représenter le modèle sous forme de chaîne.
     *
     * @return string
     */
    public function __toString()
    {
        return $this->titre ?? "";
    }
}
