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
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Formateur;

/**
 * Classe BaseChapitreValidation
 * Cette classe sert de base pour le modèle ChapitreValidation.
 */
class BaseChapitreValidation extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'chapitre',
      //  'workflowValidationSession',
      //  'user',
      //  'formateur'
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
        'chapitre_id', 'workflow_validation_session_id', 'user_id', 'formateur_id', 'validated_at', 'remarques', 'reference'
    ];
    public $manyToOne = [
        'chapitre' => [
            'model' => "Modules\\PkgCompetences\\Models\\Chapitre",
            'relation' => 'chapitre' , 
            "foreign_key" => "chapitre_id", 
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
            ],
        'formateur' => [
            'model' => "Modules\\PkgFormation\\Models\\Formateur",
            'relation' => 'formateur' , 
            "foreign_key" => "formateur_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour Chapitre.
     *
     * @return BelongsTo
     */
    public function chapitre(): BelongsTo
    {
        return $this->belongsTo(Chapitre::class, 'chapitre_id', 'id');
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
     * Relation BelongsTo pour Formateur.
     *
     * @return BelongsTo
     */
    public function formateur(): BelongsTo
    {
        return $this->belongsTo(Formateur::class, 'formateur_id', 'id');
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
