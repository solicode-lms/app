<?php

namespace Modules\PkgGapp\Services;

use Modules\PkgGapp\Models\EMetadataDefinition;

/**
 * Fournit le catalogue documenté des métadonnées Gapp (support V3, aide à la saisie et exemples).
 */
class MetadataGuideService
{
    /**
     * @var array<string, array<string, mixed>>|null
     */
    protected ?array $catalog = null;

    /**
     * Charge le catalogue statique depuis App/Data/metadata_guides.php.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function getCatalog(): array
    {
        if ($this->catalog === null) {
            $path = __DIR__ . '/../App/Data/metadata_guides.php';
            $loaded = file_exists($path) ? require $path : [];
            $this->catalog = is_array($loaded) ? $loaded : [];
        }

        return $this->catalog;
    }

    /**
     * Retourne la fiche d'aide complète pour une définition de métadonnée donnée.
     *
     * @return array<string, mixed>
     */
    public function getGuideForDefinition(EMetadataDefinition $def): array
    {
        $catalog = $this->getCatalog();
        $key = (string) ($def->reference ?: $def->name);
        $entry = $catalog[$key] ?? ($catalog[(string) $def->name] ?? []);

        $description = trim((string) ($entry['description'] ?? ''));
        if ($description === '') {
            $description = trim((string) ($def->description ?? ''));
        }

        $exampleValue = (string) ($entry['example_value'] ?? '');
        if (trim($exampleValue) === '') {
            $exampleValue = (string) ($def->default_value ?? '');
        }

        $aideSaisie = trim((string) ($entry['aide_saisie'] ?? ''));
        if ($aideSaisie === '') {
            $aideSaisie = $this->buildFallbackAideSaisie($def);
        }

        return [
            'id' => (int) $def->id,
            'reference' => (string) $def->reference,
            'name' => (string) $def->name,
            'type' => (string) $def->type,
            'scope' => (string) $def->scope,
            'groupe' => (string) $def->groupe,
            'supported_v3' => (bool) ($entry['supported_v3'] ?? false),
            'description' => $description,
            'aide_saisie' => $aideSaisie,
            'example_value' => $exampleValue,
            'default_value' => $def->default_value,
        ];
    }

    /**
     * Retourne toutes les fiches guides indexées par l'ID de `e_metadata_definitions`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllGuidesKeyedByDefinitionId(): array
    {
        $guides = [];
        $definitions = EMetadataDefinition::query()->orderBy('id')->get();

        foreach ($definitions as $def) {
            $guides[(int) $def->id] = $this->getGuideForDefinition($def);
        }

        return $guides;
    }

    /**
     * Construit une aide à la saisie par défaut selon le type et la portée.
     */
    protected function buildFallbackAideSaisie(EMetadataDefinition $def): string
    {
        $scopeLabel = strtolower((string) $def->scope) === 'model' ? 'modèle' : 'champ';
        $type = ucfirst(strtolower((string) $def->type));

        return match ($type) {
            'Boolean' => "Activer ou désactiver cette option ({$scopeLabel}).",
            'Integer' => "Saisir un nombre entier ({$scopeLabel}).",
            'Float' => "Saisir un nombre décimal ({$scopeLabel}).",
            'Json' => "Saisir un objet ou tableau JSON valide ({$scopeLabel}).",
            'Enum' => "Saisir la valeur d'énumération attendue ({$scopeLabel}).",
            default => "Saisir une valeur de type {$type} ({$scopeLabel}).",
        };
    }
}
