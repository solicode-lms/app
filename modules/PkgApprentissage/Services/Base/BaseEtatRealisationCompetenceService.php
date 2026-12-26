<?php
// Gapp v3



namespace Modules\PkgApprentissage\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Models\SysColor;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprentissage\Models\EtatRealisationCompetence;

/**
 * Service de base généré par Gapp pour l'entité EtatRealisationCompetence.
 *
 * @gapp-version V3
 */
class BaseEtatRealisationCompetenceService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EtatRealisationCompetence.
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
     * Constructeur de BaseEtatRealisationCompetenceService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EtatRealisationCompetence());
        $this->title = __('PkgApprentissage::etatRealisationCompetence.plural');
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
    public function getRelationsSummary(EtatRealisationCompetence $etatRealisationCompetence, int $limit = 10): array
    {
        $realisationCompetencesCount = $etatRealisationCompetence->realisationCompetences()->toBase()->count();
        $realisationCompetencesPreview = $etatRealisationCompetence->realisationCompetences()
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
            'realisationCompetences_count' => $realisationCompetencesCount,
            'realisationCompetences_preview' => $realisationCompetencesPreview,
        ];
    }
}
