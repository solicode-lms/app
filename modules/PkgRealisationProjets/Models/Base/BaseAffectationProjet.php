<?php
// Gapp v3


namespace Modules\PkgRealisationProjets\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgEvaluateurs\Models\Evaluateur;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgQcm\Models\AffectationQcmProjet;
use Modules\PkgRealisationTache\Models\TacheAffectation;

/**
 * Classe BaseAffectationProjet
 * Cette classe sert de base pour le modèle AffectationProjet.
 */
class BaseAffectationProjet extends BaseModel
{
    use HasFactory, HasDynamicContext, OwnedByUser;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'projet',
      //  'groupe',
      //  'anneeFormation'
    ];


    public function __construct(array $attributes = []) {
        parent::__construct($attributes); 
        $this->isOwnedByUser =  true;
        $this->ownerRelationPath = "projet.formateur.user";
    }

    
    /**
     * Les attributs remplissables pour le modèle.
     *
     * @var array
     */
    protected $fillable = [
        'projet_id', 'groupe_id', 'cache_date_lancement', 'annee_formation_id', 'date_debut', 'date_fin_live_coding_collectif', 'date_fin', 'seuil_blocage_minutes', 'seuil_live_coding', 'is_formateur_evaluateur', 'reference', 'echelle_note_cible', 'description'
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
            'relationPath' => null,
            'resolver' => 'Modules\\Core\\Services\\ActiveAnneeFormationService::resolveActiveId',
            'autoFilter' => true,
            'autoAssignOnCreate' => true,
            'immutableOnUpdate' => true,
            'hideInFilters' => true,
            'hideInForm' => true,
        ]
    ];
    public $manyToMany = [
        'Evaluateur' => ['relation' => 'evaluateurs' , "foreign_key" => "evaluateur_id" ]
    ];
    public $manyToOne = [
        'projet' => [
            'model' => "Modules\\PkgCreationProjet\\Models\\Projet",
            'relation' => 'projet' , 
            "foreign_key" => "projet_id", 
            ],
        'groupe' => [
            'model' => "Modules\\PkgApprenants\\Models\\Groupe",
            'relation' => 'groupe' , 
            "foreign_key" => "groupe_id", 
            ],
        'anneeFormation' => [
            'model' => "Modules\\PkgFormation\\Models\\AnneeFormation",
            'relation' => 'anneeFormation' , 
            "foreign_key" => "annee_formation_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour Projet.
     *
     * @return BelongsTo
     */
    public function projet(): BelongsTo
    {
        return $this->belongsTo(Projet::class, 'projet_id', 'id');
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
     * Relation BelongsTo pour AnneeFormation.
     *
     * @return BelongsTo
     */
    public function anneeFormation(): BelongsTo
    {
        return $this->belongsTo(AnneeFormation::class, 'annee_formation_id', 'id');
    }

    /**
     * Relation ManyToMany pour Evaluateurs.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function evaluateurs()
    {
        return $this->belongsToMany(Evaluateur::class, 'affectation_projet_evaluateur');
    }

    /**
     * Relation HasMany pour AffectationProjets.
     *
     * @return HasMany
     */
    public function realisationProjets(): HasMany
    {
        return $this->hasMany(RealisationProjet::class, 'affectation_projet_id', 'id');
    }
    /**
     * Relation HasMany pour AffectationProjets.
     *
     * @return HasMany
     */
    public function affectationQcmProjets(): HasMany
    {
        return $this->hasMany(AffectationQcmProjet::class, 'affectation_projet_id', 'id');
    }
    /**
     * Relation HasMany pour AffectationProjets.
     *
     * @return HasMany
     */
    public function tacheAffectations(): HasMany
    {
        return $this->hasMany(TacheAffectation::class, 'affectation_projet_id', 'id');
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
