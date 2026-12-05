<?php
// Gapp v3



namespace Modules\PkgFormation\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Module;
use Modules\PkgFormation\Services\FiliereService;

/**
 * Service de base généré par Gapp pour l'entité Module.
 *
 * @gapp-version V3
 */
class BaseModuleService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Module.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'code',
        'nom',
        'description',
        'masse_horaire',
        'filiere_id',
        'isHaveUa',
        'reference',
    ];

    protected array $index_with_relations = ['filiere'];
    protected array $booleanFields = ['isHaveUa'];
    protected array $manyToOneMeta = ['filiere' => 'code'];
    protected string $labelAttribute = 'code';

    protected array $inlineEditableFields = [
        'code',
        'nom',
        'masse_horaire',
        'filiere_id',
    ];

    protected array $inlineFieldTypes = [
        'code' => 'string',
        'nom' => 'string',
        'masse_horaire' => 'string',
        'filiere_id' => 'select',
    ];

    /**
     * Constructeur de BaseModuleService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Module());
        $this->title = __('PkgFormation::module.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $filiereService = new FiliereService();
        $filiereIds = $this->getAvailableFilterValues('filiere_id');
        $filieres = $filiereService->getByIds($filiereIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::filiere.plural'),
            'filiere_id',
            Filiere::class,
            'code',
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

        $filieres = Filiere::query()
            ->withCount('modules')
            ->orderByDesc('modules_count')
            ->orderBy('code')
            ->get(['id', 'code']);

        foreach ($filieres as $filiere) {
            if ((int) $filiere->modules_count <= 0) {
                continue;
            }

            $stats[] = [
                'icon' => 'fas fa-chart-pie',
                'label' => $filiere->code,
                'code' => 'filiere_' . $filiere->id,
                'value' => (int) $filiere->modules_count,
                'filterField' => 'filiere_id',
                'filterValue' => (string) $filiere->id,
            ];
        }

        return $stats;
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Module $module, int $limit = 10): array
    {
        $competencesCount = $module->competences()->toBase()->count();
        $competencesPreview = $module->competences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'code', 'mini_code', 'nom', 'module_id', 'description', 'reference'])
            ->map(static fn ($competence) => [
                'id' => $competence->id,
                'code' => $competence->code,
                'mini_code' => $competence->mini_code,
                'nom' => $competence->nom,
                'description' => $competence->description,
                'reference' => $competence->reference,
            ])
            ->values()
            ->all();

        $realisationModulesCount = $module->realisationModules()->toBase()->count();
        $realisationModulesPreview = $module->realisationModules()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'module_id', 'apprenant_id', 'progression_cache', 'etat_realisation_module_id', 'note_cache', 'bareme_cache', 'dernier_update', 'bareme_non_evalue_cache', 'commentaire_formateur', 'date_debut', 'note_cc_officielle', 'date_fin', 'note_efm_officielle', 'statut_docimologique', 'reference', 'progression_ideal_cache', 'taux_rythme_cache', 'pourcentage_non_valide_cache'])
            ->map(static fn ($realisationModule) => [
                'id' => $realisationModule->id,
                'progression_cache' => $realisationModule->progression_cache,
                'note_cache' => $realisationModule->note_cache,
                'bareme_cache' => $realisationModule->bareme_cache,
                'bareme_non_evalue_cache' => $realisationModule->bareme_non_evalue_cache,
                'commentaire_formateur' => $realisationModule->commentaire_formateur,
                'note_cc_officielle' => $realisationModule->note_cc_officielle,
                'note_efm_officielle' => $realisationModule->note_efm_officielle,
                'statut_docimologique' => $realisationModule->statut_docimologique,
                'reference' => $realisationModule->reference,
                'progression_ideal_cache' => $realisationModule->progression_ideal_cache,
                'taux_rythme_cache' => $realisationModule->taux_rythme_cache,
                'pourcentage_non_valide_cache' => $realisationModule->pourcentage_non_valide_cache,
                'dernier_update' => $realisationModule->dernier_update
                    ? Carbon::parse($realisationModule->dernier_update)->format('Y-m-d H:i')
                    : null,
                'date_debut' => $realisationModule->date_debut
                    ? Carbon::parse($realisationModule->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationModule->date_fin
                    ? Carbon::parse($realisationModule->date_fin)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $bordereauxOfficielsCount = $module->bordereauxOfficiels()->toBase()->count();
        $bordereauxOfficielsPreview = $module->bordereauxOfficiels()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'module_id', 'groupe_id', 'annee_formation_id', 'nb_apprenants', 'taux_conformite_calcul', 'statut', 'date_scellement', 'hash_signature', 'genere_par_user_id'])
            ->map(static fn ($bordereauxOfficiel) => [
                'id' => $bordereauxOfficiel->id,
                'reference' => $bordereauxOfficiel->reference,
                'nb_apprenants' => $bordereauxOfficiel->nb_apprenants,
                'taux_conformite_calcul' => $bordereauxOfficiel->taux_conformite_calcul,
                'statut' => $bordereauxOfficiel->statut,
                'hash_signature' => $bordereauxOfficiel->hash_signature,
                'date_scellement' => $bordereauxOfficiel->date_scellement
                    ? Carbon::parse($bordereauxOfficiel->date_scellement)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'competences_count' => $competencesCount,
            'competences_preview' => $competencesPreview,
            'realisationModules_count' => $realisationModulesCount,
            'realisationModules_preview' => $realisationModulesPreview,
            'bordereauxOfficiels_count' => $bordereauxOfficielsCount,
            'bordereauxOfficiels_preview' => $bordereauxOfficielsPreview,
        ];
    }
}
