<?php

namespace Modules\PkgGapp\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Core\App\Traits\GappCommands;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Services\Base\BaseEMetadatumService;

/**
 * Service métier EMetadatum — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class EMetadatumService extends BaseEMetadatumService
{
    use GappCommands;

    protected static int $gappCommandsSuppressedDepth = 0;

    /**
     * Exécute un bloc en différant les appels automatiques à GappCommands (mode batch Studio).
     */
    public static function withoutGappCommands(callable $callback): mixed
    {
        static::$gappCommandsSuppressedDepth++;

        try {
            return $callback();
        } finally {
            static::$gappCommandsSuppressedDepth = max(0, static::$gappCommandsSuppressedDepth - 1);
        }
    }

    protected static function shouldRunGappCommands(): bool
    {
        return static::$gappCommandsSuppressedDepth === 0 && !app()->runningUnitTests();
    }

    /**
     * Pré-remplit value_json lors du changement de définition en mode création.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function dataCalcul(array $data): array
    {
        $result = parent::dataCalcul($data);

        if (!empty($data['e_metadata_definition_id']) && empty($data['id'])) {
            $definition = EMetadataDefinition::find((int) $data['e_metadata_definition_id']);
            if ($definition && strcasecmp((string) $definition->type, FieldTypeEnum::JSON->value) === 0) {
                $defaultValue = trim((string) ($definition->default_value ?? ''));
                if ($defaultValue !== '') {
                    $result['value_json'] = $defaultValue;
                } else {
                    $guide = app(MetadataGuideService::class)->getGuideForDefinition($definition);
                    $example = trim((string) ($guide['example_value'] ?? ''));
                    if ($example !== '') {
                        $result['value_json'] = $example;
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Enrichit la sérialisation JSON avec la valeur typée, son aperçu et la fiche définition.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        $item->loadMissing('eMetadataDefinition');
        $def = $item->eMetadataDefinition;
        $guide = $def ? app(MetadataGuideService::class)->getGuideForDefinition($def) : null;
        $resolved = $item->getValue();

        $data['value_resolved'] = $resolved;
        $data['value_preview'] = $this->formatValuePreview($item, $def, $resolved);
        $data['definition_type'] = $def?->type;
        $data['definition_scope'] = $def?->scope;
        $data['definition_groupe'] = $def?->groupe;
        $data['supported_v3'] = (bool) ($guide['supported_v3'] ?? false);

        return $data;
    }

    /**
     * Crée la métadonnée puis déclenche la mise à jour Gapp hors tests unitaires.
     */
    public function create(array|object $data)
    {
        $metadatum = parent::create($data);

        if ($metadatum && static::shouldRunGappCommands()) {
            $this->updateGappCrud($metadatum->eDataField ? $metadatum->eDataField->eModel : $metadatum->eModel);
        }

        return $metadatum;
    }

    /**
     * Met à jour la métadonnée puis déclenche la mise à jour Gapp hors tests unitaires.
     */
    public function update($idOrItem, array $data)
    {
        $metadatum = parent::update($idOrItem, $data);

        if ($metadatum && static::shouldRunGappCommands()) {
            $this->updateGappCrud($metadatum->eDataField ? $metadatum->eDataField->eModel : $metadatum->eModel);
        }

        return $metadatum;
    }

    protected function formatValuePreview(Model $item, ?EMetadataDefinition $def, mixed $resolved): string
    {
        if (!$def) {
            return '—';
        }

        $type = ucfirst(strtolower((string) $def->type));

        return match ($type) {
            FieldTypeEnum::BOOLEAN->value => $item->value_boolean ? __('Oui') : __('Non'),
            FieldTypeEnum::JSON->value => $this->formatJsonExcerpt($item->value_json),
            FieldTypeEnum::TEXT->value, 'Object' => $this->formatTextExcerpt($item->value_text),
            default => ($resolved !== null && $resolved !== '') ? (string) $resolved : '—',
        };
    }

    protected function formatJsonExcerpt(mixed $rawJson): string
    {
        if (is_array($rawJson)) {
            $rawJson = json_encode($rawJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $text = trim((string) preg_replace('/\s+/', ' ', (string) $rawJson));

        return $text !== '' ? Str::limit($text, 80) : 'JSON (vide)';
    }

    protected function formatTextExcerpt(?string $rawText): string
    {
        $clean = trim(strip_tags((string) $rawText));

        return $clean !== '' ? Str::limit($clean, 80) : '—';
    }
}
