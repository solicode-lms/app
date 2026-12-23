<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\NatureLivrableService;
use Modules\PkgCreationProjet\Services\ProjetService;

/**
 * Service de base généré par Gapp pour l'entité Livrable.
 *
 * @gapp-version V3
 */
class BaseLivrableService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Livrable.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'nature_livrable_id',
        'titre',
        'projet_id',
        'description',
        'reference',
        'is_affichable_seulement_par_formateur',
    ];

    protected array $index_with_relations = ['natureLivrable', 'projet', 'taches'];
    protected array $manyToManyFields = ['taches'];
    protected array $booleanFields = ['is_affichable_seulement_par_formateur'];
    protected array $manyToOneMeta = ['natureLivrable' => 'nom', 'projet' => 'titre'];
    protected array $manyToManyMeta = ['taches' => 'titre'];
    protected string $labelAttribute = 'titre';

    protected array $inlineEditableFields = [
        'nature_livrable_id',
        'titre',
    ];

    protected array $inlineFieldTypes = [
        'nature_livrable_id' => 'select',
        'titre' => 'string',
    ];

    /**
     * Constructeur de BaseLivrableService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Livrable());
        $this->title = __('PkgCreationProjet::livrable.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $natureLivrableService = new NatureLivrableService();
        $natureLivrableIds = $this->getAvailableFilterValues('nature_livrable_id');
        $natureLivrables = $natureLivrableService->getByIds($natureLivrableIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCreationProjet::natureLivrable.plural'),
            'nature_livrable_id',
            NatureLivrable::class,
            'nom',
            $natureLivrables
        );

        if (!$this->shouldScopeByOwnership()) {
            $projetService = new ProjetService();
            $projetIds = $this->getAvailableFilterValues('projet_id');
            $projets = $projetService->getByIds($projetIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgCreationProjet::projet.plural'),
                'projet_id',
                Projet::class,
                'titre',
                $projets
            );
        }
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Livrable $livrable, int $limit = 10): array
    {
        $livrablesRealisationsCount = $livrable->livrablesRealisations()->toBase()->count();
        $livrablesRealisationsPreview = $livrable->livrablesRealisations()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'livrable_id', 'lien', 'titre', 'description', 'realisation_projet_id', 'reference'])
            ->map(static fn ($livrablesRealisation) => [
                'id' => $livrablesRealisation->id,
                'lien' => $livrablesRealisation->lien,
                'titre' => $livrablesRealisation->titre,
                'description' => $livrablesRealisation->description,
                'reference' => $livrablesRealisation->reference,
            ])
            ->values()
            ->all();

        return [
            'livrablesRealisations_count' => $livrablesRealisationsCount,
            'livrablesRealisations_preview' => $livrablesRealisationsPreview,
        ];
    }
}
