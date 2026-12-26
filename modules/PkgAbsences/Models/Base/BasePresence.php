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
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgAbsences\Models\PresenceTacheAbsence;

/**
 * Classe BasePresence
 * Cette classe sert de base pour le modèle Presence.
 */
class BasePresence extends BaseModel
{
    use HasFactory, HasDynamicContext, OwnedByUser;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'seanceFormation',
      //  'apprenant'
    ];


    public function __construct(array $attributes = []) {
        parent::__construct($attributes); 
        $this->isOwnedByUser =  true;
        $this->ownerRelationPath = "seanceFormation.seancePlanning.emploiTemps.formateur.user,apprenant.user";
    }

    
    /**
     * Les attributs remplissables pour le modèle.
     *
     * @var array
     */
    protected $fillable = [
        'reference', 'seance_formation_id', 'apprenant_id', 'confirme_apprenant_at', 'est_present', 'remarque'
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
            'relationPath' => 'seanceFormation.seancePlanning.emploiTemps',
            'resolver' => 'Modules\\Core\\Services\\ActiveAnneeFormationService::resolveActiveId',
            'autoFilter' => true,
            'autoAssignOnCreate' => false,
            'immutableOnUpdate' => false,
            'hideInFilters' => false,
            'hideInForm' => false,
        ]
    ];
    public $manyToOne = [
        'seanceFormation' => [
            'model' => "Modules\\PkgAbsences\\Models\\SeanceFormation",
            'relation' => 'seanceFormation' , 
            "foreign_key" => "seance_formation_id", 
            ],
        'apprenant' => [
            'model' => "Modules\\PkgApprenants\\Models\\Apprenant",
            'relation' => 'apprenant' , 
            "foreign_key" => "apprenant_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour SeanceFormation.
     *
     * @return BelongsTo
     */
    public function seanceFormation(): BelongsTo
    {
        return $this->belongsTo(SeanceFormation::class, 'seance_formation_id', 'id');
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
     * Relation HasMany pour Presences.
     *
     * @return HasMany
     */
    public function presenceTacheAbsences(): HasMany
    {
        return $this->hasMany(PresenceTacheAbsence::class, 'presence_id', 'id');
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
