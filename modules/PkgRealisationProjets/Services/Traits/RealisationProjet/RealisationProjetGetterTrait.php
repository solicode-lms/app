<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Illuminate\Support\Facades\Auth;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\EtatsRealisationProjetService;

trait RealisationProjetGetterTrait
{
    /**
     * Initialise les filtres stateless V3 (zéro ViewState / SessionState).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];
        $user = Auth::user();
        $isAdmin = $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole([User::RESPONSABLE_FORMATION, 'root']);
        $isFormateur = $user && !$isAdmin && $user->hasRole(Role::FORMATEUR_ROLE);
        $isApprenant = $user && !$isAdmin && !$isFormateur && $user->hasRole(Role::APPRENANT_ROLE);

        $formateurId = $isFormateur ? Formateur::where('user_id', $user->id)->value('id') : null;
        $apprenantId = $isApprenant ? Apprenant::where('user_id', $user->id)->value('id') : null;

        if (!$isFormateur && !$isApprenant) {
            $groupes = (new GroupeService())->all();
            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgApprenants::groupe.plural'),
                'AffectationProjet.Groupe_id',
                Groupe::class,
                'code',
                $groupes,
                "[name='affectation_projet_id']",
                route('affectationProjets.getData'),
                'groupe_id'
            );
        }

        if ($isFormateur && $formateurId) {
            $affectationProjets = (new AffectationProjetService())->getAffectationProjetsByFormateurId($formateurId);
        } elseif ($isApprenant && $apprenantId) {
            $affectationProjets = (new AffectationProjetService())->getAffectationProjetsByApprenantId($apprenantId);
        } else {
            $affectationProjets = AffectationProjet::all();
        }

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationProjets::affectationProjet.plural'),
            'affectation_projet_id',
            AffectationProjet::class,
            'id',
            $affectationProjets
        );

        if ($isFormateur && $formateurId) {
            $apprenants = (new FormateurService())->getApprenants($formateurId);
        } elseif ($isApprenant && $apprenantId) {
            $apprenants = (new ApprenantService())->getApprenantsDeGroupe($apprenantId);
        } else {
            $apprenants = Apprenant::all();
        }

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprenants::apprenant.plural'),
            'apprenant_id',
            Apprenant::class,
            'nom',
            $apprenants
        );

        $etatsRealisationProjetService = new EtatsRealisationProjetService();
        $etatsRealisationProjetIds = $this->getAvailableFilterValues('etats_realisation_projet_id');
        $etatsRealisationProjets = $etatsRealisationProjetService->getByIds($etatsRealisationProjetIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationProjets::etatsRealisationProjet.plural'),
            'etats_realisation_projet_id',
            EtatsRealisationProjet::class,
            'code',
            $etatsRealisationProjets
        );
    }
}
