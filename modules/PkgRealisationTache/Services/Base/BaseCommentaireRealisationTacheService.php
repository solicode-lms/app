<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\Models\CommentaireRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service de base généré par Gapp pour l'entité CommentaireRealisationTache.
 *
 * @gapp-version V3
 */
class BaseCommentaireRealisationTacheService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour CommentaireRealisationTache.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'commentaire',
        'dateCommentaire',
        'reference',
        'realisation_tache_id',
        'formateur_id',
        'apprenant_id',
    ];

    protected array $index_with_relations = ['realisationTache', 'formateur', 'apprenant'];
    protected array $dateTimeFields = ['dateCommentaire'];
    protected array $manyToOneMeta = ['realisationTache' => 'id', 'formateur' => 'nom', 'apprenant' => 'nom'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'commentaire',
        'realisation_tache_id',
        'formateur_id',
        'apprenant_id',
    ];

    protected array $inlineFieldTypes = [
        'commentaire' => 'text',
        'realisation_tache_id' => 'select',
        'formateur_id' => 'select',
        'apprenant_id' => 'select',
    ];

    /**
     * Constructeur de BaseCommentaireRealisationTacheService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new CommentaireRealisationTache());
        $this->title = __('PkgRealisationTache::commentaireRealisationTache.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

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

        $formateurService = new FormateurService();
        $formateurIds = $this->getAvailableFilterValues('formateur_id');
        $formateurs = $formateurService->getByIds($formateurIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::formateur.plural'),
            'formateur_id',
            Formateur::class,
            'nom',
            $formateurs
        );

        $apprenantService = new ApprenantService();
        $apprenantIds = $this->getAvailableFilterValues('apprenant_id');
        $apprenants = $apprenantService->getByIds($apprenantIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprenants::apprenant.plural'),
            'apprenant_id',
            Apprenant::class,
            'nom',
            $apprenants
        );
    }
}
