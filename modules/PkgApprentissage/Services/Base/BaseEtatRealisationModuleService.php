<?php
// Gapp v3



namespace Modules\PkgApprentissage\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Models\SysColor;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprentissage\Models\EtatRealisationModule;

/**
 * Service de base généré par Gapp pour l'entité EtatRealisationModule.
 *
 * @gapp-version V3
 */
class BaseEtatRealisationModuleService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EtatRealisationModule.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'code',
        'reference',
        'nom',
        'description',
        'sys_color_id',
    ];

    protected array $index_with_relations = ['sysColor'];
    protected array $manyToOneMeta = ['sysColor' => 'name'];
    protected string $labelAttribute = 'code';

    protected array $inlineEditableFields = [
        'ordre',
        'code',
        'nom',
        'sys_color_id',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'code' => 'string',
        'nom' => 'string',
        'sys_color_id' => 'select',
    ];

    /**
     * Constructeur de BaseEtatRealisationModuleService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EtatRealisationModule());
        $this->title = __('PkgApprentissage::etatRealisationModule.plural');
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
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(EtatRealisationModule $etatRealisationModule, int $limit = 10): array
    {
        $realisationModulesCount = $etatRealisationModule->realisationModules()->toBase()->count();
        $realisationModulesPreview = $etatRealisationModule->realisationModules()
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

        return [
            'realisationModules_count' => $realisationModulesCount,
            'realisationModules_preview' => $realisationModulesPreview,
        ];
    }
}
