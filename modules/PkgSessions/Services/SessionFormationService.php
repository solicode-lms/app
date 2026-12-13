<?php
 

namespace Modules\PkgSessions\Services;
use Modules\PkgSessions\Services\Base\BaseSessionFormationService;
use Modules\PkgSessions\Services\Traits\SessionFormation\SessionFormationWebImportTrait;

/**
 * Classe SessionFormationService pour gérer la persistance de l'entité SessionFormation.
 */
class SessionFormationService extends BaseSessionFormationService
{
    use SessionFormationWebImportTrait;

    /**
     * Sources paramétrables pour l'importation CSV depuis le Web (N1, N2, N3).
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $webImportSources = [
        'N1' => [
            'label' => 'N1 — Web',
            'filiere_code' => 'DWB',
            'niveau' => 1,
            'base_url' => 'https://solicode-web-mobile.github.io/autoformations-web/export/',
        ],
        'N2' => [
            'label' => 'N2 — Structurer',
            'filiere_code' => 'DMB',
            'niveau' => 2,
            'base_url' => 'https://solicode-web-mobile.github.io/autoformations-structurer/export/',
        ],
        'N3' => [
            'label' => 'N3 — Professionaliser',
            'filiere_code' => 'DMB',
            'niveau' => 3,
            'base_url' => 'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/',
        ],
    ];
    
   

    public function __construct()
    {
        parent::__construct();
        $this->ordreGroupColumn = 'filiere_id';

    }

    public function add_projet(int $sessionFormationId)
    {
        $sessionFormation = $this->find($sessionFormationId);
        if (!$sessionFormation) {
            return false; 
        }
        $value =  $sessionFormation->save();
        $this->pushServiceMessage("info","Traitement title", "message : résultat de traitement");
        return $value;
    }

    /**
     * Surcharge du tri par défaut :
     * Trie d'abord par filière (pour regrouper les sessions), puis par ordre.
     */
    public function defaultSort($query)
    {
        return $query->orderBy('filiere_id', 'asc')
                     ->orderBy('ordre', 'asc');
    }
   
}
