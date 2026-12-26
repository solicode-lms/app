<?php
// Gapp v3


namespace Modules\PkgAbsences\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgAbsences\Models\SeancePlanning;

/**
 * Classe BaseEmploiTemp
 * Cette classe sert de base pour le modèle EmploiTemp.
 */
class BaseEmploiTemp extends BaseModel
{
    use HasFactory, HasDynamicContext, OwnedByUser;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'formateur',
      //  'anneeFormation'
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
        'reference', 'titre', 'date_debut', 'date_fin', 'formateur_id', 'annee_formation_id', 'remarque', 'est_actif', 'gestion_automatique_absence'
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
    public $manyToOne = [
        'formateur' => [
            'model' => "Modules\\PkgFormation\\Models\\Formateur",
            'relation' => 'formateur' , 
            "foreign_key" => "formateur_id", 
            ],
        'anneeFormation' => [
            'model' => "Modules\\PkgFormation\\Models\\AnneeFormation",
            'relation' => 'anneeFormation' , 
            "foreign_key" => "annee_formation_id", 
            ]
    ];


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
     * Relation BelongsTo pour AnneeFormation.
     *
     * @return BelongsTo
     */
    public function anneeFormation(): BelongsTo
    {
        return $this->belongsTo(AnneeFormation::class, 'annee_formation_id', 'id');
    }


    /**
     * Relation HasMany pour EmploiTemps.
     *
     * @return HasMany
     */
    public function emploiTempsIdSeancePlannings(): HasMany
    {
        return $this->hasMany(SeancePlanning::class, 'emploi_temps_id', 'id');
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
