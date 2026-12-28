<?php

namespace Modules\PkgRealisationTache\Models;

use App\Traits\OwnedByUser;
use Modules\PkgRealisationTache\Models\Base\BaseHistoriqueRealisationTache;

class HistoriqueRealisationTache extends BaseHistoriqueRealisationTache
{
    use OwnedByUser;

    /**
     * Active le cloisonnement utilisateur via la réalisation de tâche parente.
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->isOwnedByUser = true;
        $this->ownerRelationPath = 'RealisationTache.RealisationProjet.AffectationProjet.Projet.Formateur.user,RealisationTache.RealisationProjet.AffectationProjet.evaluateurs.user,RealisationTache.RealisationProjet.Apprenant.user';
    }
}
