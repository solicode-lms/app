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
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAbsences\Models\SeanceFormation;

/**
 * Classe BaseSeancePlanning
 * Cette classe sert de base pour le modèle SeancePlanning.
 */
class BaseSeancePlanning extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'emploiTemps',
      //  'groupe'
    ];


    public function __construct(array $attributes = []) {
        parent::__construct($attributes); 
        $this->isOwnedByUser =  false;
    }

    
    /**
     * Les attributs remplissables pour le modèle.
     *
     * @var array
     */
    protected $fillable = [
        'reference', 'emploi_temps_id', 'groupe_id', 'jour_semaine', 'code_seance', 'est_confirmee', 'remarque'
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
            'relationPath' => 'emploiTemps',
            'resolver' => 'Modules\\Core\\Services\\ActiveAnneeFormationService::resolveActiveId',
            'autoFilter' => true,
            'autoAssignOnCreate' => false,
            'immutableOnUpdate' => false,
            'hideInFilters' => false,
            'hideInForm' => false,
        ]
    ];
    public $manyToOne = [
        'emploiTemps' => [
            'model' => "Modules\\PkgAbsences\\Models\\EmploiTemp",
            'relation' => 'emploiTemps' , 
            "foreign_key" => "emploi_temps_id", 
            ],
        'groupe' => [
            'model' => "Modules\\PkgApprenants\\Models\\Groupe",
            'relation' => 'groupe' , 
            "foreign_key" => "groupe_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour EmploiTemp.
     *
     * @return BelongsTo
     */
    public function emploiTemps(): BelongsTo
    {
        return $this->belongsTo(EmploiTemp::class, 'emploi_temps_id', 'id');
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
     * Relation HasMany pour SeancePlannings.
     *
     * @return HasMany
     */
    public function seanceFormations(): HasMany
    {
        return $this->hasMany(SeanceFormation::class, 'seance_planning_id', 'id');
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
