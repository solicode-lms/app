<?php

namespace Modules\PkgGapp\Services;

use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\YamlRecord;
use Modules\PkgGapp\Services\Base\BaseGappPackageService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;

/**
 * Service métier GappPackage — expose les modules/packages YAML (`gapp/project.yaml` + `gapp/schemas/` + `.gapp.json`).
 *
 * @gapp-custom-validated: 2026-12-28 | Dépôt YAML packages via YamlGappRepository & CrudCustomizationAnalyzerService
 * @gapp-version V3
 */
class GappPackageService extends BaseGappPackageService
{
    protected function repo(): YamlGappRepository
    {
        return app(YamlGappRepository::class);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function loadRawItems(): array
    {
        $index = $this->repo()->getIndex();
        $analyzer = app(CrudCustomizationAnalyzerService::class);
        $rows = [];

        foreach (($index['packages'] ?? []) as $pkg) {
            $stats = $analyzer->inspectPackage($pkg);
            $models = $pkg['models'] ?? [];
            $fullCrudCount = 0;
            foreach ($models as $m) {
                $gen = !empty($m['is_pivot_table'])
                    ? 'none'
                    : (trim((string) ($m['entity_directives']['generation'] ?? '')) ?: 'business_only');
                if ($gen === 'full_crud') {
                    $fullCrudCount++;
                }
            }

            $rows[] = [
                'id' => (int) $pkg['id'],
                'name' => (string) $pkg['name'],
                'gapp_version' => (string) ($stats['gapp_version'] ?? '—'),
                'entities_count' => count($models),
                'full_crud_count' => $fullCrudCount,
                'custom_count' => (int) ($stats['custom_models_count'] ?? 0),
                'reference' => (string) $pkg['name'],
            ];
        }

        return $rows;
    }

    /**
     * Enregistre un nouveau package dans `gapp/project.yaml` (`modules:`).
     */
    public function create(array|object $data): YamlRecord
    {
        $payload = is_object($data) ? (array) $data : $data;
        $name = trim((string) ($payload['name'] ?? ''));
        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', $name)) {
            throw new BlException(__('Le nom du package doit être en PascalCase (ex. PkgFormation).'));
        }

        $project = $this->repo()->getProject();
        $project['modules'] = is_array($project['modules'] ?? null) ? $project['modules'] : [];
        if (isset($project['modules'][$name])) {
            throw new BlException(__('Le package « :name » existe déjà.', ['name' => $name]));
        }

        $project['modules'][$name] = ['name' => $name, 'tables' => []];
        $this->repo()->writeProject($project);

        $schemasDir = $this->repo()->getBasePath() . DIRECTORY_SEPARATOR . 'schemas' . DIRECTORY_SEPARATOR . $name;
        if (!is_dir($schemasDir)) {
            @mkdir($schemasDir, 0775, true);
        }
        $this->repo()->clearCache();

        return $this->all()->firstWhere('name', $name) ?? $this->hydrateRecord([
            'id' => 0,
            'name' => $name,
            'gapp_version' => '—',
            'entities_count' => 0,
            'full_crud_count' => 0,
            'custom_count' => 0,
            'reference' => $name,
        ]);
    }

    public function update(int|string|object $idOrItem, array $data): YamlRecord
    {
        $id = is_object($idOrItem) && method_exists($idOrItem, 'getKey')
            ? (int) $idOrItem->getKey()
            : (int) $idOrItem;
        $existing = $this->find($id);
        if (!$existing) {
            throw new BlException(__('Package Gapp introuvable (:id).', ['id' => $id]));
        }

        return $existing;
    }

    public function destroy(int|string $id): bool
    {
        $existing = $this->find($id);
        if (!$existing) {
            return false;
        }
        if ((int) ($existing['entities_count'] ?? 0) > 0) {
            throw new BlException(__('Impossible de supprimer un package contenant encore des entités.'));
        }

        $name = (string) $existing['name'];
        $project = $this->repo()->getProject();
        unset($project['modules'][$name]);
        $this->repo()->writeProject($project);

        $schemasDir = $this->repo()->getBasePath() . DIRECTORY_SEPARATOR . 'schemas' . DIRECTORY_SEPARATOR . $name;
        if (is_dir($schemasDir) && count(scandir($schemasDir) ?: []) <= 2) {
            @rmdir($schemasDir);
        }
        $this->repo()->clearCache();

        return true;
    }

    public function getIndexStats(): array
    {
        $items = $this->all();
        $totalEntities = (int) $items->sum('entities_count');
        $totalFullCrud = (int) $items->sum('full_crud_count');
        $totalCustom = (int) $items->sum('custom_count');

        return [
            [
                'icon' => 'fas fa-box-open',
                'label' => __('Packages'),
                'code' => 'total',
                'value' => $items->count(),
                'filterField' => null,
                'filterValue' => null,
            ],
            [
                'icon' => 'fas fa-cubes',
                'label' => __('Entités'),
                'code' => 'entities',
                'value' => $totalEntities,
                'filterField' => null,
                'filterValue' => null,
            ],
            [
                'icon' => 'fas fa-check-circle',
                'label' => __('Full CRUD'),
                'code' => 'full_crud',
                'value' => $totalFullCrud,
                'filterField' => null,
                'filterValue' => null,
            ],
            [
                'icon' => 'fas fa-paint-brush',
                'label' => __('Entités custom'),
                'code' => 'custom',
                'value' => $totalCustom,
                'filterField' => null,
                'filterValue' => null,
            ],
        ];
    }
}
