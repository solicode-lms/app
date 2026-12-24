<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Models\SysColor;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysColorService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\ProjetService;

/**
 * Service de base généré par Gapp pour l'entité EquipeProjet.
 *
 * @gapp-version V3
 */
class BaseEquipeProjetService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EquipeProjet.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'nom',
        'description',
        'sys_color_id',
        'reference',
        'projet_id',
    ];

    protected array $index_with_relations = ['sysColor', 'projet', 'apprenants'];
    protected array $manyToManyFields = ['apprenants'];
    protected array $manyToOneMeta = ['sysColor' => 'name', 'projet' => 'titre'];
    protected array $manyToManyMeta = ['apprenants' => 'nom'];
    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'nom',
    ];

    protected array $inlineFieldTypes = [
        'nom' => 'string',
    ];

    /**
     * Constructeur de BaseEquipeProjetService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EquipeProjet());
        $this->title = __('PkgCreationProjet::equipeProjet.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $sysColorService = new SysColorService();
        $sysColorIds = $this->getAvailableFilterValues('sys_color_id');
        $sysColors = $sysColorService->getByIds($sysColorIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::sysColor.plural'),
            'sys_color_id',
            SysColor::class,
            'name',
            $sysColors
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
    public function getRelationsSummary(EquipeProjet $equipeProjet, int $limit = 10): array
    {
        $tachesCount = $equipeProjet->taches()->toBase()->count();
        $tachesPreview = $equipeProjet->taches()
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
