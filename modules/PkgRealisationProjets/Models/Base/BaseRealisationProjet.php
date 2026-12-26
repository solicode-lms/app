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
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationProjets\Models\LivrablesRealisation;
use Modules\PkgEvaluateurs\Models\EvaluationRealisationProjet;

/**
 * Classe BaseRealisationProjet
 * Cette classe sert de base pour le modèle RealisationProjet.
 */
class BaseRealisationProjet extends BaseModel
{
    use HasFactory, HasDynamicContext, OwnedByUser;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'affectationProjet',
      //  'apprenant',
      //  'etatsRealisationProjet'
    ];


    public function __construct(array $attributes = []) {
        parent::__construct($attributes); 
        $this->isOwnedByUser =  true;
        $this->ownerRelationPath = "affectationProjet.projet.formateur.user,apprenant.user";
    }

    
    /**
     * Les attributs remplissables pour le modèle.
     *
     * @var array
     */
    protected $fillable = [
        'affectation_projet_id', 'apprenant_id', 'etats_realisation_projet_id', 'cache_date_premiere_soumission', 'progression_validation_cache', 'cache_date_lancement', 'note_cache', 'date_debut', 'cache_nombre_tentatives_prototype', 'date_fin', 'cache_est_valide_prototype_premier_essai', 'cache_date_validation_prototype', 'bareme_cache', 'progression_execution_cache', 'rapport', 'reference'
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
            'relationPath' => 'affectationProjet',
            'resolver' => 'Modules\\Core\\Services\\ActiveAnneeFormationService::resolveActiveId',
            'autoFilter' => true,
            'autoAssignOnCreate' => false,
            'immutableOnUpdate' => false,
            'hideInFilters' => false,
            'hideInForm' => false,
        ]
    ];
    public $manyToOne = [
        'affectationProjet' => [
            'model' => "Modules\\PkgRealisationProjets\\Models\\AffectationProjet",
            'relation' => 'affectationProjet' , 
            "foreign_key" => "affectation_projet_id", 
            ],
        'apprenant' => [
            'model' => "Modules\\PkgApprenants\\Models\\Apprenant",
            'relation' => 'apprenant' , 
            "foreign_key" => "apprenant_id", 
            ],
        'etatsRealisationProjet' => [
            'model' => "Modules\\PkgRealisationProjets\\Models\\EtatsRealisationProjet",
            'relation' => 'etatsRealisationProjet' , 
            "foreign_key" => "etats_realisation_projet_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour AffectationProjet.
     *
     * @return BelongsTo
     */
    public function affectationProjet(): BelongsTo
    {
        return $this->belongsTo(AffectationProjet::class, 'affectation_projet_id', 'id');
    }
    /**
     * Relation BelongsTo pour Apprenant.
     *
     * @return BelongsTo
     */
    public function apprenant(): BelongsTo
    {
        return $this->belongsTo(Apprenant::class, 'apprenant_id', 'id');
    }
    /**
     * Relation BelongsTo pour EtatsRealisationProjet.
     *
     * @return BelongsTo
     */
    public function etatsRealisationProjet(): BelongsTo
    {
        return $this->belongsTo(EtatsRealisationProjet::class, 'etats_realisation_projet_id', 'id');
    }


    /**
     * Relation HasMany pour RealisationProjets.
     *
     * @return HasMany
     */
    public function realisationTaches(): HasMany
    {
        return $this->hasMany(RealisationTache::class, 'realisation_projet_id', 'id');
    }
    /**
     * Relation HasMany pour RealisationProjets.
     *
     * @return HasMany
     */
    public function livrablesRealisations(): HasMany
    {
        return $this->hasMany(LivrablesRealisation::class, 'realisation_projet_id', 'id');
    }
    /**
     * Relation HasMany pour RealisationProjets.
     *
     * @return HasMany
     */
    public function evaluationRealisationProjets(): HasMany
    {
        return $this->hasMany(EvaluationRealisationProjet::class, 'realisation_projet_id', 'id');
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
