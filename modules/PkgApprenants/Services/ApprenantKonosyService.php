<?php

namespace Modules\PkgApprenants\Services;

use Carbon\Carbon;
use Modules\PkgApprenants\Services\Base\BaseApprenantKonosyService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;

/**
 * Service métier ApprenantKonosy (business_only V3) — synchronisation import Konosys vers Apprenant / User / Groupe.
 */
class ApprenantKonosyService extends BaseApprenantKonosyService
{
    public function create(array|object $data)
    {
        $apprenantKonosy = parent::create($data);
        $this->updateOrCreateDataFromApprenantKonosys($apprenantKonosy);
        return $apprenantKonosy;
    }

    public function updateOrCreate(array $attributes, array $values)
    {
        $apprenantKonosy = parent::updateOrCreate($attributes, $values);
        $this->updateOrCreateDataFromApprenantKonosys($apprenantKonosy);
        return $apprenantKonosy;
    }

    public function updateOrCreateDataFromApprenantKonosys($apprenantKonosy): void
    {
        $codeDiplome = (string) $apprenantKonosy->CodeDiplome;
        $codeFiliere = substr($codeDiplome, 0, 3);
        $codeGroupe = $codeDiplome;
        $nationaliteCode = $apprenantKonosy->Nationalite;
        $niveauScolaireCode = $apprenantKonosy->NiveauScolaire;

        $dateInscription = Carbon::parse(str_replace('/', '-', (string) $apprenantKonosy->DateInscription));
        $anneeFormation = (new AnneeFormationService())->getOrCreateFromDateInscription($dateInscription);

        $filiere = (new FiliereService())->updateOrCreate(['code' => $codeFiliere], ['code' => $codeFiliere]);

        $groupe = (new GroupeService())->updateOrCreate(
            ['code' => $codeGroupe],
            [
                'code' => $codeGroupe,
                'filiere_id' => $filiere->id,
                'annee_formation_id' => $anneeFormation->id,
            ]
        );

        $nationalite = (new NationaliteService())->updateOrCreate(['code' => $nationaliteCode], ['code' => $nationaliteCode]);
        $niveauScolaire = (new NiveauxScolaireService())->updateOrCreate(['code' => $niveauScolaireCode], ['code' => $niveauScolaireCode]);

        $userData = [
            'name' => ucfirst(strtolower((string) $apprenantKonosy->Nom)) . '.' . ucfirst(strtolower((string) $apprenantKonosy->Prenom)),
            'email' => strtolower((string) $apprenantKonosy->MatriculeEtudiant) . '@ofppt-edu.ma',
            'password' => bcrypt('12345678'),
        ];

        $user = (new UserService())->updateOrCreate(
            ['email' => $userData['email']],
            $userData
        );
        $user->assignRole(Role::APPRENANT_ROLE);

        $apprenantService = new ApprenantService();

        $apprenantService->updateOrCreate(
            ['matricule' => $apprenantKonosy->MatriculeEtudiant],
            [
                'nom' => $apprenantKonosy->Nom,
                'prenom' => $apprenantKonosy->Prenom,
                'prenom_arab' => $apprenantKonosy->Nom_Arabe,
                'nom_arab' => $apprenantKonosy->Prenom_Arabe,
                'tele_num' => $apprenantKonosy->NTelephone,
                'matricule' => $apprenantKonosy->MatriculeEtudiant,
                'sexe' => $apprenantKonosy->Sexe,
                'actif' => strtolower((string) $apprenantKonosy->EtudiantActif) === 'oui',
                'diplome' => $apprenantKonosy->Diplome,
                'date_naissance' => Carbon::parse(str_replace('/', '-', (string) $apprenantKonosy->DateNaissance))->format('Y/m/d'),
                'date_inscription' => $dateInscription->format('Y/m/d'),
                'lieu_naissance' => $apprenantKonosy->LieuNaissance,
                'cin' => $apprenantKonosy->CIN,
                'adresse' => $apprenantKonosy->Adresse,
                'nationalite_id' => $nationalite->id,
                'niveaux_scolaire_id' => $niveauScolaire->id,
                'user_id' => $user->id,
                'groupes' => [$groupe->id],
            ]
        );
    }
}
