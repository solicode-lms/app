<?php

namespace Modules\PkgGapp\Services;

use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;

/**
 * Fournit le catalogue documenté des directives Gapp depuis `gapp/catalogue-directives.yaml` (SSOT YAML).
 */
class MetadataGuideService
{
    private YamlGappRepository $yamlRepo;

    public function __construct(?YamlGappRepository $yamlRepo = null)
    {
        $this->yamlRepo = $yamlRepo ?? app(YamlGappRepository::class);
    }

    /**
     * Retourne la fiche complète d'une directive depuis le catalogue YAML.
     *
     * @param array<string, mixed>|EMetadataDefinition $def
     * @return array<string, mixed>
     */
    public function getGuideForDefinition(array|EMetadataDefinition $def): array
    {
        if ($def instanceof EMetadataDefinition) {
            $slug = (string) ($def->reference ?: $def->name);
            $scope = $this->yamlRepo->normalizeScope((string) $def->scope);
            $yamlEntry = $this->yamlRepo->findDirectiveDefinition($scope, $slug);
            if ($yamlEntry !== null) {
                return $this->formatYamlEntry($yamlEntry);
            }

            $titleFr = trim((string) ($def->title_fr ?? '')) ?: $slug;
            $example = (string) ($def->example_value ?? $def->default_value ?? '');
            return [
                'id' => (int) $def->id,
                'reference' => $slug,
                'slug' => $slug,
                'name' => $slug,
                'title_fr' => $titleFr,
                'type' => ucfirst(strtolower((string) $def->type)),
                'scope' => $scope,
                'category' => (string) ($def->groupe ?? ''),
                'groupe' => (string) ($def->groupe ?? ''),
                'is_implemented' => (bool) ($def->supported_v3 ?? false),
                'description' => trim((string) ($def->description ?? '')),
                'aide_saisie' => trim((string) ($def->aide_saisie ?? '')) ?: $this->buildFallbackAideSaisie($scope, (string) $def->type),
                'example_value' => $example,
                'default_value' => $def->default_value,
            ];
        }

        return $this->formatYamlEntry($def);
    }

    /**
     * Retourne toutes les fiches guides indexées par ID du catalogue YAML.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllGuidesKeyedByDefinitionId(): array
    {
        $guides = [];
        $catalog = $this->yamlRepo->getCatalog();

        foreach (($catalog['directives'] ?? []) as $entry) {
            $guides[(int) $entry['id']] = $this->formatYamlEntry($entry);
        }

        return $guides;
    }

    /**
     * @param array<string, mixed> $entry
     * @return array<string, mixed>
     */
    protected function formatYamlEntry(array $entry): array
    {
        $scope = (string) ($entry['scope'] ?? 'attribute');
        $slug = (string) ($entry['slug'] ?? $entry['reference'] ?? '');
        $type = ucfirst(strtolower((string) ($entry['type'] ?? 'String')));

        $rawExample = $entry['example_value'] ?? $entry['default_value'] ?? null;
        if (is_array($rawExample)) {
            $exampleStr = (string) json_encode($rawExample, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } elseif (is_bool($rawExample)) {
            $exampleStr = $rawExample ? 'true' : 'false';
        } else {
            $exampleStr = $rawExample !== null ? (string) $rawExample : '';
        }

        return [
            'id' => (int) ($entry['id'] ?? 0),
            'key' => "{$scope}.{$slug}",
            'reference' => $slug,
            'slug' => $slug,
            'name' => $slug,
            'title_fr' => (string) ($entry['title_fr'] ?? $slug),
            'type' => $type,
            'scope' => $scope,
            'category' => (string) ($entry['category'] ?? ''),
            'groupe' => (string) ($entry['category'] ?? ''),
            'is_implemented' => (bool) ($entry['is_implemented'] ?? false),
            'description' => (string) ($entry['description'] ?? ''),
            'aide_saisie' => $this->buildFallbackAideSaisie($scope, $type),
            'example_value' => $exampleStr,
            'default_value' => $entry['default_value'] ?? null,
        ];
    }

    protected function buildFallbackAideSaisie(string $scope, string $type): string
    {
        $scopeLabel = match ($scope) {
            'project' => 'projet',
            'entity', 'model' => 'entité',
            'relation' => 'relation',
            default => 'attribut',
        };
        $normType = ucfirst(strtolower($type));

        return match ($normType) {
            'Boolean' => "Activer ou désactiver cette directive ({$scopeLabel}).",
            'Integer' => "Saisir un nombre entier ({$scopeLabel}).",
            'Float' => "Saisir un nombre décimal ({$scopeLabel}).",
            'Json' => "Saisir un objet ou tableau JSON valide ({$scopeLabel}).",
            default => "Saisir une valeur texte ({$scopeLabel}).",
        };
    }
}
