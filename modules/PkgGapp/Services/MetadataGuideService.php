<?php

namespace Modules\PkgGapp\Services;

use Modules\PkgGapp\Models\EMetadataDefinition;

/**
 * Fournit le catalogue documenté des métadonnées Gapp directement depuis e_metadata_definitions (SSOT).
 */
class MetadataGuideService
{
    /**
     * Retourne la fiche complète d'une définition de métadonnée depuis la base de données.
     *
     * @return array<string, mixed>
     */
    public function getGuideForDefinition(EMetadataDefinition $def): array
    {
        $titleFr = trim((string) ($def->title_fr ?? ''));
        if ($titleFr === '') {
            $titleFr = (string) ($def->name ?: $def->reference);
        }

        $description = trim((string) ($def->description ?? ''));
        $exampleValue = (string) ($def->example_value ?? '');
        if (trim($exampleValue) === '') {
            $exampleValue = (string) ($def->default_value ?? '');
        }

        $aideSaisie = trim((string) ($def->aide_saisie ?? ''));
        if ($aideSaisie === '') {
            $aideSaisie = $this->buildFallbackAideSaisie($def);
        }

        return [
            'id' => (int) $def->id,
            'reference' => (string) $def->reference,
            'name' => (string) $def->name,
            'title_fr' => $titleFr,
            'type' => (string) $def->type,
            'scope' => (string) $def->scope,
            'groupe' => (string) $def->groupe,
            'ui_tab' => (string) ($def->ui_tab ?? ''),
            'ui_subgroup' => (string) ($def->ui_subgroup ?? ''),
            'supported_v3' => (bool) $def->supported_v3,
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
