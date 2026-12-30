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
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgAutorisation\Models\User;

/**
 * Classe BaseSessionValidation
 * Cette classe sert de base pour le modèle SessionValidation.
 */
class BaseSessionValidation extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'sessionFormation',
      //  'workflowValidationSession',
      //  'user'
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
        'session_formation_id', 'workflow_validation_session_id', 'user_id', 'validated_at', 'remarques', 'reference'
    ];
    public $manyToOne = [
        'sessionFormation' => [
            'model' => "Modules\\PkgSessions\\Models\\SessionFormation",
            'relation' => 'sessionFormation' , 
            "foreign_key" => "session_formation_id", 
            ],
        'workflowValidationSession' => [
            'model' => "Modules\\PkgSessions\\Models\\WorkflowValidationSession",
            'relation' => 'workflowValidationSession' , 
            "foreign_key" => "workflow_validation_session_id", 
            ],
        'user' => [
            'model' => "Modules\\PkgAutorisation\\Models\\User",
            'relation' => 'user' , 
            "foreign_key" => "user_id", 
            ]
    ];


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
     * Relation BelongsTo pour WorkflowValidationSession.
     *
     * @return BelongsTo
     */
    public function workflowValidationSession(): BelongsTo
    {
        return $this->belongsTo(WorkflowValidationSession::class, 'workflow_validation_session_id', 'id');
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
     * Méthode __toString pour représenter le modèle sous forme de chaîne.
     *
     * @return string
     */
    public function __toString()
    {
        return $this->reference ?? "";
    }
}
