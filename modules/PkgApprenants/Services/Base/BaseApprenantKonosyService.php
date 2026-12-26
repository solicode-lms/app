<?php
// Gapp v3



namespace Modules\PkgApprenants\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\ApprenantKonosy;

/**
 * Service de base généré par Gapp pour l'entité ApprenantKonosy.
 *
 * @gapp-version V3
 */
class BaseApprenantKonosyService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour ApprenantKonosy.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'MatriculeEtudiant',
        'Nom',
        'Prenom',
        'Sexe',
        'EtudiantActif',
        'Diplome',
        'Principale',
        'LibelleLong',
        'CodeDiplome',
        'DateNaissance',
        'DateInscription',
        'LieuNaissance',
        'CIN',
        'NTelephone',
        'Adresse',
        'Nationalite',
        'Nom_Arabe',
        'Prenom_Arabe',
        'NiveauScolaire',
        'reference',
    ];

    protected string $labelAttribute = 'Nom';

    protected array $inlineEditableFields = [
        'Nom',
    ];

    protected array $inlineFieldTypes = [
        'Nom' => 'string',
    ];

    /**
     * Constructeur de BaseApprenantKonosyService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new ApprenantKonosy());
        $this->title = __('PkgApprenants::apprenantKonosy.plural');
    }
}
