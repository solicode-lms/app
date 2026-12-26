<?php
// Gapp v3



namespace Modules\PkgCompetences\Services\Base;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\Base3Service;
use Modules\PkgCompetences\Models\Competence;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Services\FiliereService;

/**
 * Service de base généré par Gapp pour l'entité Competence.
 *
 * @gapp-version V3
 */
class BaseCompetenceService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Competence.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'code',
        'mini_code',
        'nom',
        'module_id',
        'description',
        'reference',
    ];

    protected array $index_with_relations = ['module'];
    protected array $manyToOneMeta = ['module' => 'code'];
    protected string $labelAttribute = 'code';

    protected array $inlineEditableFields = [
        'code',
        'mini_code',
        'nom',
        'module_id',
    ];

    protected array $inlineFieldTypes = [
        'code' => 'string',
        'mini_code' => 'string',
        'nom' => 'string',
        'module_id' => 'select',
    ];

    /**
     * Constructeur de BaseCompetenceService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Competence());
        $this->title = __('PkgCompetences::competence.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $filiereService = new FiliereService();
        $filiereIds = $this->getAvailableFilterValues('Module.Filiere_id');
        $filieres = $filiereService->getByIds($filiereIds);

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgFormation::filiere.plural'),
            'Module.Filiere_id',
            Filiere::class,
            'id',
            'id',
            $filieres
        );
    }

    /**
     * Retourne le total global et la répartition par relation pour le DataGrid V3.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getIndexStats(): array
    {
        $stats = parent::getIndexStats();

        $countsByFiliere = $this->applyOwnershipScope($this->model->newQuery())
            ->reorder()
            ->select('module_id', DB::raw('COUNT(*) as aggregate'))
            ->whereNotNull('module_id')
            ->groupBy('module_id')
            ->pluck('aggregate', 'module_id');

        if ($countsByFiliere->isNotEmpty()) {
            $filieres = Filiere::query()
                ->whereIn('id', $countsByFiliere->keys())
                ->orderBy('code')
                ->get(['id', 'code']);

            foreach ($filieres as $filiere) {
                $stats[] = [
                    'icon' => 'fas fa-chart-pie',
                    'label' => $filiere->code,
                    'code' => 'filiere_' . $filiere->id,
                    'value' => (int) ($countsByFiliere[$filiere->id] ?? 0),
                    'filterField' => 'module_id',
                    'filterValue' => (string) $filiere->id,
                ];
            }
        }

        return $stats;
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Competence $competence, int $limit = 10): array
    {
        $microCompetencesCount = $competence->microCompetences()->toBase()->count();
        $microCompetencesPreview = $competence->microCompetences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'code', 'titre', 'sous_titre', 'competence_id', 'lien', 'description', 'reference'])
            ->map(static fn ($microCompetence) => [
                'id' => $microCompetence->id,
                'ordre' => $microCompetence->ordre,
                'code' => $microCompetence->code,
                'titre' => $microCompetence->titre,
                'sous_titre' => $microCompetence->sous_titre,
                'lien' => $microCompetence->lien,
                'description' => $microCompetence->description,
                'reference' => $microCompetence->reference,
            ])
            ->values()
            ->all();

        $realisationCompetencesCount = $competence->realisationCompetences()->toBase()->count();
        $realisationCompetencesPreview = $competence->realisationCompetences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'competence_id', 'realisation_module_id', 'apprenant_id', 'progression_cache', 'note_cache', 'etat_realisation_competence_id', 'bareme_cache', 'bareme_non_evalue_cache', 'dernier_update', 'commentaire_formateur', 'date_debut', 'date_fin', 'reference', 'progression_ideal_cache', 'taux_rythme_cache', 'pourcentage_non_valide_cache'])
            ->map(static fn ($realisationCompetence) => [
                'id' => $realisationCompetence->id,
                'progression_cache' => $realisationCompetence->progression_cache,
                'note_cache' => $realisationCompetence->note_cache,
                'bareme_cache' => $realisationCompetence->bareme_cache,
                'bareme_non_evalue_cache' => $realisationCompetence->bareme_non_evalue_cache,
                'commentaire_formateur' => $realisationCompetence->commentaire_formateur,
                'reference' => $realisationCompetence->reference,
                'progression_ideal_cache' => $realisationCompetence->progression_ideal_cache,
                'taux_rythme_cache' => $realisationCompetence->taux_rythme_cache,
                'pourcentage_non_valide_cache' => $realisationCompetence->pourcentage_non_valide_cache,
                'dernier_update' => $realisationCompetence->dernier_update
                    ? Carbon::parse($realisationCompetence->dernier_update)->format('Y-m-d H:i')
                    : null,
                'date_debut' => $realisationCompetence->date_debut
                    ? Carbon::parse($realisationCompetence->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationCompetence->date_fin
                    ? Carbon::parse($realisationCompetence->date_fin)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'microCompetences_count' => $microCompetencesCount,
            'microCompetences_preview' => $microCompetencesPreview,
            'realisationCompetences_count' => $realisationCompetencesCount,
            'realisationCompetences_preview' => $realisationCompetencesPreview,
        ];
    }
}
