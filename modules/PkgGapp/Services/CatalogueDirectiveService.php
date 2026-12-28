<?php

namespace Modules\PkgGapp\Services;

use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\YamlRecord;
use Modules\PkgGapp\Services\Base\BaseCatalogueDirectiveService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;

/**
 * Service métier CatalogueDirective — persiste dans les 4 fichiers `gapp/catalogue-directives/{project,entity,attribute,relation}.yaml`
 * et régénère automatiquement l'index IA compact `gapp/catalogue-directives/INDEX.md`.
 *
 * @gapp-custom-validated: 2026-12-27 | Dépôt YAML multi-fichiers par portée + régénération automatique INDEX.md
 * @gapp-version V3
 */
class CatalogueDirectiveService extends BaseCatalogueDirectiveService
{
    protected function repo(): YamlGappRepository
    {
        return app(YamlGappRepository::class);
    }

    /**
     * Charge toutes les directives depuis les 4 fichiers YAML du catalogue.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function loadRawItems(): array
    {
        $catalog = $this->repo()->getCatalog();
        $rows = [];

        foreach (($catalog['directives'] ?? []) as $d) {
            $rows[] = [
                'id' => (int) $d['id'],
                'slug' => (string) $d['slug'],
                'scope' => (string) $d['scope'],
                'category' => (string) $d['category'],
                'title_fr' => (string) $d['title_fr'],
                'type' => (string) $d['type'],
                'is_implemented' => (bool) ($d['is_implemented'] ?? false),
                'description' => (string) ($d['description'] ?? ''),
                'default_value' => $this->stringifyScalar($d['default_value'] ?? null),
                'example_value' => $this->stringifyScalar($d['example_value'] ?? null),
                'reference' => (string) ($d['reference'] ?? "{$d['scope']}.{$d['slug']}"),
            ];
        }

        return $rows;
    }

    /**
     * Crée une nouvelle directive dans `gapp/catalogue-directives/<scope>.yaml` et régénère `INDEX.md`.
     */
    public function create(array|object $data): YamlRecord
    {
        $payload = is_object($data) ? (array) $data : $data;
        $saved = $this->repo()->saveDirectiveDefinition($payload);

        return $this->hydrateRecord([
            'id' => (int) ($saved['id'] ?? 0),
            'slug' => (string) ($saved['slug'] ?? ''),
            'scope' => (string) ($saved['scope'] ?? 'attribute'),
            'category' => (string) ($saved['category'] ?? ''),
            'title_fr' => (string) ($saved['title_fr'] ?? ''),
            'type' => (string) ($saved['type'] ?? 'String'),
            'is_implemented' => (bool) ($saved['is_implemented'] ?? false),
            'description' => (string) ($saved['description'] ?? ''),
            'default_value' => $this->stringifyScalar($saved['default_value'] ?? null),
            'example_value' => $this->stringifyScalar($saved['example_value'] ?? null),
            'reference' => (string) ($saved['reference'] ?? ''),
        ]);
    }

    /**
     * Met à jour une directive existante dans son fichier YAML de portée et régénère `INDEX.md`.
     */
    public function update(int|string|object $idOrItem, array $data): YamlRecord
    {
        $id = is_object($idOrItem) && method_exists($idOrItem, 'getKey')
            ? $idOrItem->getKey()
            : $idOrItem;
        $existing = $this->find($id);
        if (!$existing) {
            throw new BlException(__('Directive introuvable (:id).', ['id' => (string) $id]));
        }

        $merged = array_merge($existing->toArray(), $data);
        $saved = $this->repo()->saveDirectiveDefinition(
            $merged,
            (string) $existing->getAttribute('scope'),
            (string) $existing->getAttribute('slug')
        );

        return $this->hydrateRecord([
            'id' => (int) ($saved['id'] ?? $id),
            'slug' => (string) ($saved['slug'] ?? ''),
            'scope' => (string) ($saved['scope'] ?? 'attribute'),
            'category' => (string) ($saved['category'] ?? ''),
            'title_fr' => (string) ($saved['title_fr'] ?? ''),
            'type' => (string) ($saved['type'] ?? 'String'),
            'is_implemented' => (bool) ($saved['is_implemented'] ?? false),
            'description' => (string) ($saved['description'] ?? ''),
            'default_value' => $this->stringifyScalar($saved['default_value'] ?? null),
            'example_value' => $this->stringifyScalar($saved['example_value'] ?? null),
            'reference' => (string) ($saved['reference'] ?? ''),
        ]);
    }

    /**
     * Supprime une directive de son fichier YAML de portée et régénère `INDEX.md`.
     */
    public function destroy(int|string $id): bool
    {
        $existing = $this->find($id);
        if (!$existing) {
            return false;
        }

        $this->repo()->deleteDirectiveDefinition(
            (string) $existing->getAttribute('scope'),
            (string) $existing->getAttribute('slug')
        );

        return true;
    }

    /**
     * Filtres dynamiques alimentés depuis le catalogue YAML.
     */
    public function initFieldsFilterable(): void
    {
        $catalog = $this->repo()->getCatalog();
        $catOptions = [];
        foreach (($catalog['categories'] ?? []) as $cat) {
            if (is_array($cat) && !empty($cat['key'])) {
                $catOptions[] = ['id' => (string) $cat['key'], 'label' => (string) ($cat['label'] ?? $cat['key'])];
            }
        }

        $this->fieldsFilterable = [
            [
                'label' => ucfirst(__('PkgGapp::catalogueDirective.scope')),
                'field' => 'scope',
                'type' => 'String',
                'placeholder' => __('Toutes les portées'),
                'options' => [
                    ['id' => 'project', 'label' => 'Projet (Niveau 0)'],
                    ['id' => 'entity', 'label' => 'Entité (Niveau 1)'],
                    ['id' => 'attribute', 'label' => 'Attribut (Niveau 2)'],
                    ['id' => 'relation', 'label' => 'Relation (Niveau 3)'],
                ],
            ],
            [
                'label' => ucfirst(__('PkgGapp::catalogueDirective.category')),
                'field' => 'category',
                'type' => 'String',
                'placeholder' => __('Toutes catégories'),
                'options' => $catOptions,
            ],
            [
                'label' => ucfirst(__('PkgGapp::catalogueDirective.type')),
                'field' => 'type',
                'type' => 'String',
                'placeholder' => __('Tous les types'),
                'options' => [
                    ['id' => 'Boolean', 'label' => 'Boolean'],
                    ['id' => 'String', 'label' => 'String'],
                    ['id' => 'Integer', 'label' => 'Integer'],
                    ['id' => 'Float', 'label' => 'Float'],
                    ['id' => 'Json', 'label' => 'Json'],
                ],
            ],
            [
                'label' => ucfirst(__('PkgGapp::catalogueDirective.is_implemented')),
                'field' => 'is_implemented',
                'type' => 'Boolean',
                'placeholder' => __('Tous les états'),
                'options' => [
                    ['id' => '1', 'label' => __('Implémenté')],
                    ['id' => '0', 'label' => __("N'est pas implémenté")],
                ],
            ],
        ];
    }

    public function getIndexStats(): array
    {
        $all = $this->all();
        $implemented = $all->where('is_implemented', true)->count();
        $pending = $all->where('is_implemented', false)->count();

        return [
            [
                'icon' => 'fas fa-book-open',
                'label' => __('Catalogue'),
                'code' => 'total',
                'value' => $all->count(),
                'filterField' => null,
                'filterValue' => null,
            ],
            [
                'icon' => 'fas fa-check-circle',
                'label' => __('Implémenté'),
                'code' => 'implemented',
                'value' => $implemented,
                'filterField' => 'is_implemented',
                'filterValue' => '1',
            ],
            [
                'icon' => 'fas fa-clock',
                'label' => __("N'est pas implémenté"),
                'code' => 'not_implemented',
                'value' => $pending,
                'filterField' => 'is_implemented',
                'filterValue' => '0',
            ],
        ];
    }

    protected function stringifyScalar(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return (string) $value;
    }
}
