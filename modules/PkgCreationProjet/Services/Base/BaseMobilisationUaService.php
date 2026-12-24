<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgCreationProjet\Models\MobilisationUa;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\ProjetService;

/**
 * Service de base généré par Gapp pour l'entité MobilisationUa.
 *
 * @gapp-version V3
 */
class BaseMobilisationUaService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour MobilisationUa.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'unite_apprentissage_id',
        'bareme_evaluation_prototype',
        'bareme_evaluation_projet',
        'criteres_evaluation_prototype',
        'criteres_evaluation_projet',
        'description',
        'projet_id',
        'reference',
    ];

    protected array $index_with_relations = ['uniteApprentissage', 'projet'];
    protected array $manyToOneMeta = ['uniteApprentissage' => 'code', 'projet' => 'titre'];
    protected string $labelAttribute = 'id';
    protected array $readOnlyFields = ['bareme_evaluation_prototype', 'bareme_evaluation_projet'];
    protected array $immutableOnEditFields = ['unite_apprentissage_id'];

    protected array $inlineEditableFields = [
        'unite_apprentissage_id',
    ];

    protected array $inlineFieldTypes = [
        'unite_apprentissage_id' => 'select',
    ];

    /**
     * Constructeur de BaseMobilisationUaService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new MobilisationUa());
        $this->title = __('PkgCreationProjet::mobilisationUa.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $uniteApprentissageService = new UniteApprentissageService();
        $uniteApprentissageIds = $this->getAvailableFilterValues('unite_apprentissage_id');
        $uniteApprentissages = $uniteApprentissageService->getByIds($uniteApprentissageIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::uniteApprentissage.plural'),
            'unite_apprentissage_id',
            UniteApprentissage::class,
            'code',
            $uniteApprentissages
        );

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

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(MobilisationUa $mobilisationUa, int $limit = 10): array
    {
        $tachesCount = $mobilisationUa->taches()->toBase()->count();
        $tachesPreview = $mobilisationUa->taches()
            ->with(['livrables:id,titre'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'priorite', 'titre', 'projet_id', 'description', 'dateDebut', 'dateFin', 'reference', 'note', 'equipe_projet_id', 'phase_projet_id', 'is_live_coding_task', 'phase_evaluation_id', 'chapitre_id', 'seuil_live_coding', 'mobilisation_ua_id', 'projet_origine_note_id'])
            ->map(static fn ($tache) => [
                'id' => $tache->id,
                'ordre' => $tache->ordre,
                'priorite' => $tache->priorite,
                'titre' => $tache->titre,
                'description' => $tache->description,
                'reference' => $tache->reference,
                'note' => $tache->note,
                'seuil_live_coding' => $tache->seuil_live_coding,
                'is_live_coding_task' => (bool) $tache->is_live_coding_task,
                'dateDebut' => $tache->dateDebut
                    ? Carbon::parse($tache->dateDebut)->format('Y-m-d H:i')
                    : null,
                'dateFin' => $tache->dateFin
                    ? Carbon::parse($tache->dateFin)->format('Y-m-d H:i')
                    : null,
                'livrables' => $tache->livrables->pluck('titre')->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'taches_count' => $tachesCount,
            'taches_preview' => $tachesPreview,
        ];
    }
}
