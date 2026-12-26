<?php
// Gapp v3



namespace Modules\PkgQcm\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Models\SysColor;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysColorService;
use Modules\PkgQcm\Models\EtatRealisationQcm;

/**
 * Service de base généré par Gapp pour l'entité EtatRealisationQcm.
 *
 * @gapp-version V3
 */
class BaseEtatRealisationQcmService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EtatRealisationQcm.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'titre',
        'description',
        'is_editable_by_formateur',
        'sys_color_id',
    ];

    protected array $index_with_relations = ['sysColor'];
    protected array $booleanFields = ['is_editable_by_formateur'];
    protected array $manyToOneMeta = ['sysColor' => 'name'];
    protected string $labelAttribute = 'titre';

    protected array $inlineEditableFields = [
        'titre',
        'sys_color_id',
    ];

    protected array $inlineFieldTypes = [
        'titre' => 'string',
        'sys_color_id' => 'select',
    ];

    /**
     * Constructeur de BaseEtatRealisationQcmService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EtatRealisationQcm());
        $this->title = __('PkgQcm::etatRealisationQcm.plural');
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
    public function getRelationsSummary(EtatRealisationQcm $etatRealisationQcm, int $limit = 10): array
    {
        $realisationQcmsCount = $etatRealisationQcm->realisationQcms()->toBase()->count();
        $realisationQcmsPreview = $etatRealisationQcm->realisationQcms()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'affectation_qcm_projet_id', 'qcm_id', 'apprenant_id', 'etat_realisation_qcm_id', 'date_debut', 'date_fin', 'date_soumission', 'date_validation', 'note_obtenu', 'statut'])
            ->map(static fn ($realisationQcm) => [
                'id' => $realisationQcm->id,
                'reference' => $realisationQcm->reference,
                'note_obtenu' => $realisationQcm->note_obtenu,
                'statut' => $realisationQcm->statut,
                'date_debut' => $realisationQcm->date_debut
                    ? Carbon::parse($realisationQcm->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationQcm->date_fin
                    ? Carbon::parse($realisationQcm->date_fin)->format('Y-m-d H:i')
                    : null,
                'date_soumission' => $realisationQcm->date_soumission
                    ? Carbon::parse($realisationQcm->date_soumission)->format('Y-m-d H:i')
                    : null,
                'date_validation' => $realisationQcm->date_validation
                    ? Carbon::parse($realisationQcm->date_validation)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'realisationQcms_count' => $realisationQcmsCount,
            'realisationQcms_preview' => $realisationQcmsPreview,
        ];
    }
}
