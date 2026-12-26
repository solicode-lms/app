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
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Models\Presence;

/**
 * Classe BaseSeanceFormation
 * Cette classe sert de base pour le modèle SeanceFormation.
 */
class BaseSeanceFormation extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'seancePlanning'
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
        'reference', 'seance_planning_id', 'date_seance', 'remarque', 'est_cloturee', 'forcer_confirmation_apprenant', 'est_creee_automatiquement'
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
            'relationPath' => 'seancePlanning.emploiTemps',
            'resolver' => 'Modules\\Core\\Services\\ActiveAnneeFormationService::resolveActiveId',
            'autoFilter' => true,
            'autoAssignOnCreate' => false,
            'immutableOnUpdate' => false,
            'hideInFilters' => false,
            'hideInForm' => false,
        ]
    ];
    public $manyToOne = [
        'seancePlanning' => [
            'model' => "Modules\\PkgAbsences\\Models\\SeancePlanning",
            'relation' => 'seancePlanning' , 
            "foreign_key" => "seance_planning_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour SeancePlanning.
     *
     * @return BelongsTo
     */
    public function seancePlanning(): BelongsTo
    {
        return $this->belongsTo(SeancePlanning::class, 'seance_planning_id', 'id');
    }


    /**
     * Relation HasMany pour SeanceFormations.
     *
     * @return HasMany
     */
    public function presences(): HasMany
    {
        return $this->hasMany(Presence::class, 'seance_formation_id', 'id');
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
