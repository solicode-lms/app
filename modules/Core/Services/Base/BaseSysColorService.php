<?php
// Gapp v3



namespace Modules\Core\Services\Base;

use Modules\Core\Models\SysColor;
use Modules\Core\Services\Base3Service;

/**
 * Service de base généré par Gapp pour l'entité SysColor.
 *
 * @gapp-version V3
 */
class BaseSysColorService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour SysColor.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'name',
        'hex',
        'reference',
    ];

    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
    ];

    /**
     * Constructeur de BaseSysColorService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new SysColor());
        $this->title = __('Core::sysColor.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(SysColor $sysColor, int $limit = 10): array
    {
        $equipeProjetsCount = $sysColor->equipeProjets()->toBase()->count();
        $equipeProjetsPreview = $sysColor->equipeProjets()
            ->with(['apprenants:id,nom'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'nom', 'description', 'sys_color_id', 'reference', 'projet_id'])
            ->map(static fn ($equipeProjet) => [
                'id' => $equipeProjet->id,
                'nom' => $equipeProjet->nom,
                'description' => $equipeProjet->description,
                'reference' => $equipeProjet->reference,
                'apprenants' => $equipeProjet->apprenants->pluck('nom')->values()->all(),
            ])
            ->values()
            ->all();

        $etatRealisationTachesCount = $sysColor->etatRealisationTaches()->toBase()->count();
        $etatRealisationTachesPreview = $sysColor->etatRealisationTaches()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'nom', 'workflow_tache_id', 'sys_color_id', 'is_editable_only_by_formateur', 'reference', 'formateur_id', 'description'])
            ->map(static fn ($etatRealisationTache) => [
                'id' => $etatRealisationTache->id,
                'ordre' => $etatRealisationTache->ordre,
                'nom' => $etatRealisationTache->nom,
                'reference' => $etatRealisationTache->reference,
                'description' => $etatRealisationTache->description,
                'is_editable_only_by_formateur' => (bool) $etatRealisationTache->is_editable_only_by_formateur,
            ])
            ->values()
            ->all();

        $sysModelsCount = $sysColor->sysModels()->toBase()->count();
        $sysModelsPreview = $sysColor->sysModels()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'name', 'model', 'sys_module_id', 'sys_color_id', 'reference', 'icone', 'description'])
            ->map(static fn ($sysModel) => [
                'id' => $sysModel->id,
                'name' => $sysModel->name,
                'model' => $sysModel->model,
                'reference' => $sysModel->reference,
                'icone' => $sysModel->icone,
                'description' => $sysModel->description,
            ])
            ->values()
            ->all();

        $etatEvaluationProjetsCount = $sysColor->etatEvaluationProjets()->toBase()->count();
        $etatEvaluationProjetsPreview = $sysColor->etatEvaluationProjets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'code', 'titre', 'description', 'reference', 'sys_color_id'])
            ->map(static fn ($etatEvaluationProjet) => [
                'id' => $etatEvaluationProjet->id,
                'ordre' => $etatEvaluationProjet->ordre,
                'code' => $etatEvaluationProjet->code,
                'titre' => $etatEvaluationProjet->titre,
                'description' => $etatEvaluationProjet->description,
                'reference' => $etatEvaluationProjet->reference,
            ])
            ->values()
            ->all();

        $etatRealisationChapitresCount = $sysColor->etatRealisationChapitres()->toBase()->count();
        $etatRealisationChapitresPreview = $sysColor->etatRealisationChapitres()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'nom', 'code', 'sys_color_id', 'is_editable_only_by_formateur', 'description', 'reference'])
            ->map(static fn ($etatRealisationChapitre) => [
                'id' => $etatRealisationChapitre->id,
                'ordre' => $etatRealisationChapitre->ordre,
                'nom' => $etatRealisationChapitre->nom,
                'code' => $etatRealisationChapitre->code,
                'description' => $etatRealisationChapitre->description,
                'reference' => $etatRealisationChapitre->reference,
                'is_editable_only_by_formateur' => (bool) $etatRealisationChapitre->is_editable_only_by_formateur,
            ])
            ->values()
            ->all();

        $sysModulesCount = $sysColor->sysModules()->toBase()->count();
        $sysModulesPreview = $sysColor->sysModules()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'name', 'slug', 'description', 'is_active', 'version', 'sys_color_id', 'reference'])
            ->map(static fn ($sysModule) => [
                'id' => $sysModule->id,
                'ordre' => $sysModule->ordre,
                'name' => $sysModule->name,
                'slug' => $sysModule->slug,
                'description' => $sysModule->description,
                'is_active' => $sysModule->is_active,
                'version' => $sysModule->version,
                'reference' => $sysModule->reference,
            ])
            ->values()
            ->all();

        $etatRealisationCompetencesCount = $sysColor->etatRealisationCompetences()->toBase()->count();
        $etatRealisationCompetencesPreview = $sysColor->etatRealisationCompetences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'code', 'reference', 'nom', 'description', 'sys_color_id'])
            ->map(static fn ($etatRealisationCompetence) => [
                'id' => $etatRealisationCompetence->id,
                'ordre' => $etatRealisationCompetence->ordre,
                'code' => $etatRealisationCompetence->code,
                'reference' => $etatRealisationCompetence->reference,
                'nom' => $etatRealisationCompetence->nom,
                'description' => $etatRealisationCompetence->description,
            ])
            ->values()
            ->all();

        $etatRealisationMicroCompetencesCount = $sysColor->etatRealisationMicroCompetences()->toBase()->count();
        $etatRealisationMicroCompetencesPreview = $sysColor->etatRealisationMicroCompetences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'nom', 'code', 'sys_color_id', 'is_editable_only_by_formateur', 'description', 'reference'])
            ->map(static fn ($etatRealisationMicroCompetence) => [
                'id' => $etatRealisationMicroCompetence->id,
                'ordre' => $etatRealisationMicroCompetence->ordre,
                'nom' => $etatRealisationMicroCompetence->nom,
                'code' => $etatRealisationMicroCompetence->code,
                'description' => $etatRealisationMicroCompetence->description,
                'reference' => $etatRealisationMicroCompetence->reference,
                'is_editable_only_by_formateur' => (bool) $etatRealisationMicroCompetence->is_editable_only_by_formateur,
            ])
            ->values()
            ->all();

        $etatsRealisationProjetsCount = $sysColor->etatsRealisationProjets()->toBase()->count();
        $etatsRealisationProjetsPreview = $sysColor->etatsRealisationProjets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'titre', 'code', 'description', 'reference', 'sys_color_id', 'is_editable_by_formateur'])
            ->map(static fn ($etatsRealisationProjet) => [
                'id' => $etatsRealisationProjet->id,
                'ordre' => $etatsRealisationProjet->ordre,
                'titre' => $etatsRealisationProjet->titre,
                'code' => $etatsRealisationProjet->code,
                'description' => $etatsRealisationProjet->description,
                'reference' => $etatsRealisationProjet->reference,
                'is_editable_by_formateur' => (bool) $etatsRealisationProjet->is_editable_by_formateur,
            ])
            ->values()
            ->all();

        $etatRealisationModulesCount = $sysColor->etatRealisationModules()->toBase()->count();
        $etatRealisationModulesPreview = $sysColor->etatRealisationModules()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'code', 'reference', 'nom', 'description', 'sys_color_id'])
            ->map(static fn ($etatRealisationModule) => [
                'id' => $etatRealisationModule->id,
                'ordre' => $etatRealisationModule->ordre,
                'code' => $etatRealisationModule->code,
                'reference' => $etatRealisationModule->reference,
                'nom' => $etatRealisationModule->nom,
                'description' => $etatRealisationModule->description,
            ])
            ->values()
            ->all();

        $etatRealisationUasCount = $sysColor->etatRealisationUas()->toBase()->count();
        $etatRealisationUasPreview = $sysColor->etatRealisationUas()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'nom', 'code', 'sys_color_id', 'is_editable_only_by_formateur', 'description', 'reference'])
            ->map(static fn ($etatRealisationUa) => [
                'id' => $etatRealisationUa->id,
                'ordre' => $etatRealisationUa->ordre,
                'nom' => $etatRealisationUa->nom,
                'code' => $etatRealisationUa->code,
                'description' => $etatRealisationUa->description,
                'reference' => $etatRealisationUa->reference,
                'is_editable_only_by_formateur' => (bool) $etatRealisationUa->is_editable_only_by_formateur,
            ])
            ->values()
            ->all();

        $sectionWidgetsCount = $sysColor->sectionWidgets()->toBase()->count();
        $sectionWidgetsPreview = $sysColor->sectionWidgets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'icone', 'titre', 'sous_titre', 'sys_color_id', 'reference'])
            ->map(static fn ($sectionWidget) => [
                'id' => $sectionWidget->id,
                'ordre' => $sectionWidget->ordre,
                'icone' => $sectionWidget->icone,
                'titre' => $sectionWidget->titre,
                'sous_titre' => $sectionWidget->sous_titre,
                'reference' => $sectionWidget->reference,
            ])
            ->values()
            ->all();

        $etatRealisationQcmsCount = $sysColor->etatRealisationQcms()->toBase()->count();
        $etatRealisationQcmsPreview = $sysColor->etatRealisationQcms()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'titre', 'description', 'is_editable_by_formateur', 'sys_color_id'])
            ->map(static fn ($etatRealisationQcm) => [
                'id' => $etatRealisationQcm->id,
                'reference' => $etatRealisationQcm->reference,
                'titre' => $etatRealisationQcm->titre,
                'description' => $etatRealisationQcm->description,
                'is_editable_by_formateur' => (bool) $etatRealisationQcm->is_editable_by_formateur,
            ])
            ->values()
            ->all();

        $widgetsCount = $sysColor->widgets()->toBase()->count();
        $widgetsPreview = $sysColor->widgets()
            ->with(['roles:id,name'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'icon', 'name', 'label', 'type_id', 'model_id', 'operation_id', 'color', 'sys_color_id', 'reference', 'section_widget_id', 'parameters'])
            ->map(static fn ($widget) => [
                'id' => $widget->id,
                'ordre' => $widget->ordre,
                'icon' => $widget->icon,
                'name' => $widget->name,
                'label' => $widget->label,
                'color' => $widget->color,
                'reference' => $widget->reference,
                'parameters' => $widget->parameters,
                'roles' => $widget->roles->pluck('name')->values()->all(),
            ])
            ->values()
            ->all();

        $labelProjetsCount = $sysColor->labelProjets()->toBase()->count();
        $labelProjetsPreview = $sysColor->labelProjets()
            ->with(['realisationTaches:id,id', 'taches:id,titre'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'nom', 'description', 'projet_id', 'sys_color_id', 'reference'])
            ->map(static fn ($labelProjet) => [
                'id' => $labelProjet->id,
                'nom' => $labelProjet->nom,
                'description' => $labelProjet->description,
                'reference' => $labelProjet->reference,
                'realisationTaches' => $labelProjet->realisationTaches->pluck('id')->values()->all(),
                'taches' => $labelProjet->taches->pluck('titre')->values()->all(),
            ])
            ->values()
            ->all();

        $workflowTachesCount = $sysColor->workflowTaches()->toBase()->count();
        $workflowTachesPreview = $sysColor->workflowTaches()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'code', 'titre', 'description', 'is_editable_only_by_formateur', 'reference', 'sys_color_id'])
            ->map(static fn ($workflowTache) => [
                'id' => $workflowTache->id,
                'ordre' => $workflowTache->ordre,
                'code' => $workflowTache->code,
                'titre' => $workflowTache->titre,
                'description' => $workflowTache->description,
                'reference' => $workflowTache->reference,
                'is_editable_only_by_formateur' => (bool) $workflowTache->is_editable_only_by_formateur,
            ])
            ->values()
            ->all();

        return [
            'equipeProjets_count' => $equipeProjetsCount,
            'equipeProjets_preview' => $equipeProjetsPreview,
            'etatRealisationTaches_count' => $etatRealisationTachesCount,
            'etatRealisationTaches_preview' => $etatRealisationTachesPreview,
            'sysModels_count' => $sysModelsCount,
            'sysModels_preview' => $sysModelsPreview,
            'etatEvaluationProjets_count' => $etatEvaluationProjetsCount,
            'etatEvaluationProjets_preview' => $etatEvaluationProjetsPreview,
            'etatRealisationChapitres_count' => $etatRealisationChapitresCount,
            'etatRealisationChapitres_preview' => $etatRealisationChapitresPreview,
            'sysModules_count' => $sysModulesCount,
            'sysModules_preview' => $sysModulesPreview,
            'etatRealisationCompetences_count' => $etatRealisationCompetencesCount,
            'etatRealisationCompetences_preview' => $etatRealisationCompetencesPreview,
            'etatRealisationMicroCompetences_count' => $etatRealisationMicroCompetencesCount,
            'etatRealisationMicroCompetences_preview' => $etatRealisationMicroCompetencesPreview,
            'etatsRealisationProjets_count' => $etatsRealisationProjetsCount,
            'etatsRealisationProjets_preview' => $etatsRealisationProjetsPreview,
            'etatRealisationModules_count' => $etatRealisationModulesCount,
            'etatRealisationModules_preview' => $etatRealisationModulesPreview,
            'etatRealisationUas_count' => $etatRealisationUasCount,
            'etatRealisationUas_preview' => $etatRealisationUasPreview,
            'sectionWidgets_count' => $sectionWidgetsCount,
            'sectionWidgets_preview' => $sectionWidgetsPreview,
            'etatRealisationQcms_count' => $etatRealisationQcmsCount,
            'etatRealisationQcms_preview' => $etatRealisationQcmsPreview,
            'widgets_count' => $widgetsCount,
            'widgets_preview' => $widgetsPreview,
            'labelProjets_count' => $labelProjetsCount,
            'labelProjets_preview' => $labelProjetsPreview,
            'workflowTaches_count' => $workflowTachesCount,
            'workflowTaches_preview' => $workflowTachesPreview,
        ];
    }
}
