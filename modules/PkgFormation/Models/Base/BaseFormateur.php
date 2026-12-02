<?php
// Ce fichier est maintenu par ESSARRAJ Fouad


namespace Modules\PkgFormation\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Specialite;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgRealisationTache\Models\CommentaireRealisationTache;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgTableauBord\Models\LogActiviteFormateur;
use Modules\PkgQcm\Models\Qcm;
use Modules\PkgTableauBord\Models\Remediation;

/**
 * Classe BaseFormateur
 * Cette classe sert de base pour le modèle Formateur.
 */
class BaseFormateur extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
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
        'matricule', 'nom', 'prenom', 'prenom_arab', 'nom_arab', 'email', 'tele_num', 'adresse', 'diplome', 'echelle', 'echelon', 'profile_image', 'user_id', 'reference'
    ];
    public $manyToMany = [
        'Specialite' => ['relation' => 'specialites' , "foreign_key" => "specialite_id" ],
        'Groupe' => ['relation' => 'groupes' , "foreign_key" => "groupe_id" ]
    ];
    public $manyToOne = [
        'user' => [
            'model' => "Modules\\PkgAutorisation\\Models\\User",
            'relation' => 'user' , 
            "foreign_key" => "user_id", 
            ]
    ];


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
     * Relation ManyToMany pour Specialites.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function specialites()
    {
        return $this->belongsToMany(Specialite::class, 'formateur_specialite');
    }
    /**
     * Relation ManyToMany pour Groupes.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function groupes()
    {
        return $this->belongsToMany(Groupe::class, 'formateur_groupe');
    }

    /**
     * Relation HasMany pour Formateurs.
     *
     * @return HasMany
     */
    public function chapitres(): HasMany
    {
        return $this->hasMany(Chapitre::class, 'formateur_id', 'id');
    }
    /**
     * Relation HasMany pour Formateurs.
     *
     * @return HasMany
     */
    public function commentaireRealisationTaches(): HasMany
    {
        return $this->hasMany(CommentaireRealisationTache::class, 'formateur_id', 'id');
    }
    /**
     * Relation HasMany pour Formateurs.
     *
     * @return HasMany
     */
    public function etatRealisationTaches(): HasMany
    {
        return $this->hasMany(EtatRealisationTache::class, 'formateur_id', 'id');
    }
    /**
     * Relation HasMany pour Formateurs.
     *
     * @return HasMany
     */
    public function emploiTemps(): HasMany
    {
        return $this->hasMany(EmploiTemp::class, 'formateur_id', 'id');
    }
    /**
     * Relation HasMany pour Formateurs.
     *
     * @return HasMany
     */
    public function projets(): HasMany
    {
        return $this->hasMany(Projet::class, 'formateur_id', 'id');
    }
    /**
     * Relation HasMany pour Formateurs.
     *
     * @return HasMany
     */
    public function logActiviteFormateurs(): HasMany
    {
        return $this->hasMany(LogActiviteFormateur::class, 'formateur_id', 'id');
    }
    /**
     * Relation HasMany pour Formateurs.
     *
     * @return HasMany
     */
    public function qcms(): HasMany
    {
        return $this->hasMany(Qcm::class, 'formateur_id', 'id');
    }
    /**
     * Relation HasMany pour Formateurs.
     *
     * @return HasMany
     */
    public function remediations(): HasMany
    {
        return $this->hasMany(Remediation::class, 'formateur_id', 'id');
    }



    /**
     * Méthode __toString pour représenter le modèle sous forme de chaîne.
     *
     * @return string
     */
    public function __toString()
    {
        return $this->nom ?? "";
    }
}
