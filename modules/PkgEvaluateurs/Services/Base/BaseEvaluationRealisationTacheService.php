<?php
// Gapp v3



namespace Modules\PkgEvaluateurs\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgEvaluateurs\Models\Evaluateur;
use Modules\PkgEvaluateurs\Models\EvaluationRealisationProjet;
use Modules\PkgEvaluateurs\Models\EvaluationRealisationTache;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgEvaluateurs\Services\EvaluationRealisationProjetService;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service de base généré par Gapp pour l'entité EvaluationRealisationTache.
 *
 * @gapp-version V3
 */
class BaseEvaluationRealisationTacheService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EvaluationRealisationTache.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'realisation_tache_id',
        'evaluateur_id',
        'note',
        'message',
        'evaluation_realisation_projet_id',
        'reference',
    ];

    protected array $index_with_relations = ['realisationTache', 'evaluateur', 'evaluationRealisationProjet'];
    protected array $manyToOneMeta = ['realisationTache' => 'id', 'evaluateur' => 'nom', 'evaluationRealisationProjet' => 'id'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'realisation_tache_id',
        'note',
    ];

    protected array $inlineFieldTypes = [
        'realisation_tache_id' => 'select',
        'note' => 'number',
    ];

    /**
     * Constructeur de BaseEvaluationRealisationTacheService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EvaluationRealisationTache());
        $this->title = __('PkgEvaluateurs::evaluationRealisationTache.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'realisation_tache_id' => ['admin'],
            'evaluateur_id' => ['admin'],
            'evaluation_realisation_projet_id' => ['admin'],
        ];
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

        $evaluateurService = new EvaluateurService();
        $evaluateurIds = $this->getAvailableFilterValues('evaluateur_id');
        $evaluateurs = $evaluateurService->getByIds($evaluateurIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgEvaluateurs::evaluateur.plural'),
            'evaluateur_id',
            Evaluateur::class,
            'nom',
            $evaluateurs
        );

        $evaluationRealisationProjetService = new EvaluationRealisationProjetService();
        $evaluationRealisationProjetIds = $this->getAvailableFilterValues('evaluation_realisation_projet_id');
        $evaluationRealisationProjets = $evaluationRealisationProjetService->getByIds($evaluationRealisationProjetIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgEvaluateurs::evaluationRealisationProjet.plural'),
            'evaluation_realisation_projet_id',
            EvaluationRealisationProjet::class,
            'id',
            $evaluationRealisationProjets
        );
    }
}
