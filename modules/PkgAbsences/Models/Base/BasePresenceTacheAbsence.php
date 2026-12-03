<?php
// Ce fichier est maintenu par ESSARRAJ Fouad


namespace Modules\PkgAbsences\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;

/**
 * Classe BasePresenceTacheAbsence
 * Cette classe sert de base pour le modèle PresenceTacheAbsence.
 */
class BasePresenceTacheAbsence extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'presence',
      //  'realisationTache',
      //  'ancienEtatRealisationTache'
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
        'reference', 'presence_id', 'realisation_tache_id', 'ancien_etat_realisation_tache_id'
    ];
    public $manyToOne = [
        'presence' => [
            'model' => "Modules\\PkgAbsences\\Models\\Presence",
            'relation' => 'presence' , 
            "foreign_key" => "presence_id", 
            ],
        'realisationTache' => [
            'model' => "Modules\\PkgRealisationTache\\Models\\RealisationTache",
            'relation' => 'realisationTache' , 
            "foreign_key" => "realisation_tache_id", 
            ],
        'ancienEtatRealisationTache' => [
            'model' => "Modules\\PkgRealisationTache\\Models\\EtatRealisationTache",
            'relation' => 'ancienEtatRealisationTache' , 
            "foreign_key" => "ancien_etat_realisation_tache_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour Presence.
     *
     * @return BelongsTo
     */
    public function presence(): BelongsTo
    {
        return $this->belongsTo(Presence::class, 'presence_id', 'id');
    }
    /**
     * Relation BelongsTo pour RealisationTache.
     *
     * @return BelongsTo
     */
    public function realisationTache(): BelongsTo
    {
        return $this->belongsTo(RealisationTache::class, 'realisation_tache_id', 'id');
    }
    /**
     * Relation BelongsTo pour EtatRealisationTache.
     *
     * @return BelongsTo
     */
    public function ancienEtatRealisationTache(): BelongsTo
    {
        return $this->belongsTo(EtatRealisationTache::class, 'ancien_etat_realisation_tache_id', 'id');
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
