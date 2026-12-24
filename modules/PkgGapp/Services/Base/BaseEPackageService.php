<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgGapp\Models\EPackage;

/**
 * Service de base généré par Gapp pour l'entité EPackage.
 *
 * @gapp-version V3
 */
class BaseEPackageService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EPackage.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'name',
        'description',
    ];

    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
    ];

    /**
     * Constructeur de BaseEPackageService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EPackage());
        $this->title = __('PkgGapp::ePackage.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(EPackage $ePackage, int $limit = 10): array
    {
        $eModelsCount = $ePackage->eModels()->toBase()->count();
        $eModelsPreview = $ePackage->eModels()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'name', 'table_name', 'icon', 'is_pivot_table', 'description', 'e_package_id'])
            ->map(static fn ($eModel) => [
                'id' => $eModel->id,
                'reference' => $eModel->reference,
                'name' => $eModel->name,
                'table_name' => $eModel->table_name,
                'icon' => $eModel->icon,
                'description' => $eModel->description,
                'is_pivot_table' => (bool) $eModel->is_pivot_table,
            ])
            ->values()
            ->all();

        return [
            'eModels_count' => $eModelsCount,
            'eModels_preview' => $eModelsPreview,
        ];
    }
}
