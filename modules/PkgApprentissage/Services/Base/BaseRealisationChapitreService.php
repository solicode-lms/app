<?php
// Gapp v3



namespace Modules\PkgApprentissage\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;
use Modules\PkgApprentissage\Models\RealisationChapitre;
use Modules\PkgApprentissage\Services\EtatRealisationChapitreService;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service de base généré par Gapp pour l'entité RealisationChapitre.
 *
 * @gapp-version V3
 */
class BaseRealisationChapitreService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour RealisationChapitre.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'chapitre_id',
        'etat_realisation_chapitre_id',
        'date_debut',
        'date_fin',
        'dernier_update',
        'realisation_ua_id',
        'realisation_tache_id',
        'commentaire_formateur',
        'reference',
    ];

    protected array $index_with_relations = ['chapitre', 'etatRealisationChapitre.sysColor', 'realisationUa', 'realisationTache'];
    protected array $dateTimeFields = ['date_debut', 'date_fin', 'dernier_update'];
    protected array $manyToOneMeta = ['chapitre' => 'code', 'etatRealisationChapitre' => 'nom', 'realisationUa' => 'id', 'realisationTache' => 'id'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'chapitre_id',
        'etat_realisation_chapitre_id',
    ];

    protected array $inlineFieldTypes = [
        'chapitre_id' => 'select',
        'etat_realisation_chapitre_id' => 'select',
    ];

    /**
     * Constructeur de BaseRealisationChapitreService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new RealisationChapitre());
        $this->title = __('PkgApprentissage::realisationChapitre.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'chapitre_id' => ['root'],
            'apprenant' => ['root'],
            'date_debut' => ['root'],
            'date_fin' => ['root'],
            'realisation_ua_id' => ['root'],
            'realisation_tache_id' => ['root'],
            'commentaire_formateur' => ['formateur'],
        ];
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $microCompetenceService = new MicroCompetenceService();
        $microCompetenceIds = $this->getAvailableFilterValues('Chapitre.UniteApprentissage.Micro_competence_id');
        $microCompetences = $microCompetenceService->getByIds($microCompetenceIds);

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgCompetences::microCompetence.plural'),
            'Chapitre.UniteApprentissage.Micro_competence_id',
            MicroCompetence::class,
            'id',
            'id',
            $microCompetences,
            '[name=\'chapitre_id\']',
            route('chapitres.getData'),
            'uniteApprentissage.micro_competence_id'
        );

        $chapitreService = new ChapitreService();
        $chapitreIds = $this->getAvailableFilterValues('chapitre_id');
        $chapitres = $chapitreService->getByIds($chapitreIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::chapitre.plural'),
            'chapitre_id',
            Chapitre::class,
            'code',
            $chapitres
        );

        $etatRealisationChapitreService = new EtatRealisationChapitreService();
        $etatRealisationChapitreIds = $this->getAvailableFilterValues('etat_realisation_chapitre_id');
        $etatRealisationChapitres = $etatRealisationChapitreService->getByIds($etatRealisationChapitreIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprentissage::etatRealisationChapitre.plural'),
            'etat_realisation_chapitre_id',
            EtatRealisationChapitre::class,
            'nom',
            $etatRealisationChapitres
        );

        $groupeService = new GroupeService();
        $groupeIds = $this->getAvailableFilterValues('RealisationUa.RealisationMicroCompetence.Apprenant.Groupes.Id');
        $groupes = $groupeService->getByIds($groupeIds);

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgApprenants::groupe.plural'),
            'RealisationUa.RealisationMicroCompetence.Apprenant.Groupes.Id',
            Groupe::class,
            'id',
            'id',
            $groupes,
            '[name=\'RealisationUa.RealisationMicroCompetence.Apprenant_id\']',
            route('apprenants.getData'),
            'Groupes.Id'
        );

        $apprenantService = new ApprenantService();
        $apprenantIds = $this->getAvailableFilterValues('RealisationUa.RealisationMicroCompetence.Apprenant_id');
        $apprenants = $apprenantService->getByIds($apprenantIds);

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgApprenants::apprenant.plural'),
            'RealisationUa.RealisationMicroCompetence.Apprenant_id',
            Apprenant::class,
            'id',
            'id',
            $apprenants
        );

        $realisationTacheService = new RealisationTacheService();
        $realisationTacheIds = $this->getAvailableFilterValues('realisation_tache_id');
        $realisationTaches = $realisationTacheService->getByIds($realisationTacheIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationTache::realisationTache.plural'),
            'realisation_tache_id',
            RealisationTache::class,
            'id',
            $realisationTaches
        );
    }
}
