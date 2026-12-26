<?php

namespace Modules\PkgRealisationProjets\App\Requests;

use Modules\PkgCreationProjet\Models\Projet;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\App\Requests\Base\BaseAffectationProjetRequest;
use Modules\PkgRealisationProjets\Models\AffectationProjet;

class AffectationProjetRequest extends BaseAffectationProjetRequest
{
    /**
     * Déduit automatiquement `groupe_id` et `annee_formation_id` depuis le `Projet` parent
     * (et l'année de formation en cours en secours) afin que le formulaire n'ait pas à
     * ressaisir ces champs déterminés par le Projet.
     */
    protected function prepareForValidation()
    {
        $id = $this->route('affectationProjet') ?? $this->route('affectation_projet') ?? null;
        $existing = $id ? AffectationProjet::with('projet.groupe')->find($id) : null;

        $projetId = $this->input('projet_id') ?: $existing?->projet_id;
        $projet = $projetId ? Projet::with('groupe')->find($projetId) : null;

        $merge = [];

        if (empty($this->input('projet_id')) && $projet?->id) {
            $merge['projet_id'] = (int) $projet->id;
        }

        if (empty($this->input('groupe_id'))) {
            $resolvedGroupeId = $existing?->groupe_id ?: $projet?->groupe_id;
            if ($resolvedGroupeId) {
                $merge['groupe_id'] = (int) $resolvedGroupeId;
            }
        }

        if (empty($this->input('annee_formation_id'))) {
            $resolvedAnneeId = $existing?->annee_formation_id
                ?: $projet?->groupe?->annee_formation_id
                ?: ActiveAnneeFormationService::resolveActiveId()
                ?: app(AnneeFormationService::class)->getCurrentAnneeFormation()?->id;
            if ($resolvedAnneeId) {
                $merge['annee_formation_id'] = (int) $resolvedAnneeId;
            }
        }

        if ($this->isMethod('post')) {
            if ($this->input('seuil_blocage_minutes') === null || $this->input('seuil_blocage_minutes') === '') {
                $merge['seuil_blocage_minutes'] = AffectationProjet::getMoyenneSeuilBlocage();
            }
            if ($this->input('seuil_live_coding') === null || $this->input('seuil_live_coding') === '') {
                $merge['seuil_live_coding'] = 50;
            }
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }

        parent::prepareForValidation();
    }
}
