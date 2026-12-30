<?php
// Gapp v3


namespace Modules\PkgSessions\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgSessions\Models\ChapitreValidation;
use Modules\PkgSessions\Models\SessionValidation;

/**
 * Classe BaseWorkflowValidationSession
 * Cette classe sert de base pour le modèle WorkflowValidationSession.
 */
class BaseWorkflowValidationSession extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'proposeParUser'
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
        'ordre', 'code', 'titre', 'cible', 'roles_autorises', 'is_obligatoire_affectation', 'statut_proposition', 'is_active', 'propose_par_user_id', 'description', 'reference'
    ];
    public $manyToOne = [
        'proposeParUser' => [
            'model' => "Modules\\PkgAutorisation\\Models\\User",
            'relation' => 'proposeParUser' , 
            "foreign_key" => "propose_par_user_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour User.
     *
     * @return BelongsTo
     */
    public function proposeParUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'propose_par_user_id', 'id');
    }


    /**
     * Relation HasMany pour WorkflowValidationSessions.
     *
     * @return HasMany
     */
    public function chapitreValidations(): HasMany
    {
        return $this->hasMany(ChapitreValidation::class, 'workflow_validation_session_id', 'id');
    }
    /**
     * Relation HasMany pour WorkflowValidationSessions.
     *
     * @return HasMany
     */
    public function sessionValidations(): HasMany
    {
        return $this->hasMany(SessionValidation::class, 'workflow_validation_session_id', 'id');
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
