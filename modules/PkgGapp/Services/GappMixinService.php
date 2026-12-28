<?php

namespace Modules\PkgGapp\Services;

use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\YamlRecord;
use Modules\PkgGapp\Services\Base\BaseGappMixinService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;

/**
 * Service métier GappMixin — CRUD complet sur `gapp/mixins/*.yaml` avec validation `symfony/yaml`.
 *
 * @gapp-custom-validated: 2026-12-28 | Stockage direct dans gapp/mixins/*.yaml via YamlGappRepository
 * @gapp-version V3
 */
class GappMixinService extends BaseGappMixinService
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
        return $this->repo()->listMixinEntries();
    }

    public function create(array|object $data): YamlRecord
    {
        $payload = is_object($data) ? (array) $data : $data;
        $saved = $this->repo()->saveMixinYaml(
            (string) ($payload['slug'] ?? ''),
            (string) ($payload['yaml_content'] ?? ''),
            (string) ($payload['description'] ?? '')
        );

        return $this->hydrateRecord($saved);
    }

    public function update(int|string|object $idOrItem, array $data): YamlRecord
    {
        $id = is_object($idOrItem) && method_exists($idOrItem, 'getKey')
            ? (int) $idOrItem->getKey()
            : (int) $idOrItem;
        $existing = $this->find($id);
        if (!$existing) {
            throw new BlException(__('Mixin Gapp introuvable (:id).', ['id' => $id]));
        }

        $saved = $this->repo()->saveMixinYaml(
            (string) ($data['slug'] ?? $existing['slug']),
            (string) ($data['yaml_content'] ?? $existing['yaml_content']),
            (string) ($data['description'] ?? $existing['description']),
            (string) $existing['slug']
        );

        return $this->hydrateRecord($saved);
    }

    public function destroy(int|string $id): bool
    {
        $existing = $this->find($id);
        if (!$existing) {
            return false;
        }
        if ((int) ($existing['used_by_count'] ?? 0) > 0) {
            throw new BlException(__('Impossible de supprimer un mixin encore utilisé par :n entité(s).', [
                'n' => (int) $existing['used_by_count'],
            ]));
        }

        return $this->repo()->deleteMixinYaml((string) $existing['slug']);
    }
}
