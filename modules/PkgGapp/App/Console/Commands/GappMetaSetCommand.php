<?php

namespace Modules\PkgGapp\App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;
use Modules\PkgGapp\App\Enums\MetadataScopeEnum;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;

class GappMetaSetCommand extends Command
{
    private const VALUE_COLUMNS = [
        'value_boolean',
        'value_string',
        'value_integer',
        'value_float',
        'value_date',
        'value_datetime',
        'value_enum',
        'value_json',
        'value_text',
    ];

    protected $signature = 'gapp:meta-set
        {--model= : Nom ou référence du modèle cible (ex. MenuItem ou menu_items)}
        {--def= : Référence de la définition de métadonnée (mode unitaire)}
        {--field= : Nom ou référence du champ cible (optionnel, mode unitaire)}
        {--value= : Valeur de la métadonnée (mode unitaire)}
        {--file= : Chemin vers un fichier JSON contenant un tableau d\'entrées (mode lot)}
        {--json= : Chaîne JSON contenant un tableau d\'entrées (mode lot)}';

    protected $description = 'Crée ou met à jour directement des métadonnées Gapp (e_metadata) sans déclencher make:crud ni meta:export.';

    public function handle(): int
    {
        $modelInput = trim((string) ($this->option('model') ?? ''));
        if ($modelInput === '') {
            $this->error('L\'option --model est obligatoire.');
            return self::FAILURE;
        }

        $model = EModel::where('name', $modelInput)
            ->orWhere('reference', $modelInput)
            ->first();

        if (!$model) {
            $this->error("Modèle introuvable : {$modelInput}");
            return self::FAILURE;
        }

        try {
            $entries = $this->resolveEntries();
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $created = 0;
        $updated = 0;

        try {
            DB::transaction(function () use ($model, $entries, &$created, &$updated) {
                foreach ($entries as $index => $entry) {
                    $result = $this->applyEntry($model, $entry, $index);
                    if ($result->wasRecentlyCreated) {
                        $created++;
                    } else {
                        $updated++;
                    }
                }
            });
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info(sprintf(
            'Métadonnées appliquées pour %s : %d créée(s), %d mise(s) à jour.',
            $model->name,
            $created,
            $updated
        ));

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{def: string, field: ?string, value: mixed}>
     */
    private function resolveEntries(): array
    {
        $fileOption = $this->option('file');
        $jsonOption = $this->option('json');
        $defOption = $this->option('def');
        $fieldOption = $this->option('field');
        $valueOption = $this->option('value');

        if ($fileOption !== null && $jsonOption !== null) {
            throw new InvalidArgumentException('Utilisez --file ou --json, mais pas les deux simultanément.');
        }

        $isBatch = $fileOption !== null || $jsonOption !== null;
        if ($isBatch && $defOption !== null) {
            throw new InvalidArgumentException('L\'option --def ne peut pas être combinée avec --file ou --json.');
        }

        if ($isBatch) {
            if ($fileOption !== null) {
                $path = $this->resolveFilePath((string) $fileOption);
                $rawJson = file_get_contents($path);
                if ($rawJson === false) {
                    throw new InvalidArgumentException("Impossible de lire le fichier : {$path}");
                }
            } else {
                $rawJson = (string) $jsonOption;
            }

            $decoded = json_decode($rawJson, false);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded) || !array_is_list($decoded)) {
                throw new InvalidArgumentException('Le payload lot doit être un tableau JSON valide d\'entrées.');
            }

            if (count($decoded) === 0) {
                throw new InvalidArgumentException('Le tableau JSON d\'entrées est vide.');
            }

            $entries = [];
            foreach ($decoded as $index => $item) {
                if (!is_object($item)) {
                    throw new InvalidArgumentException("Entrée #{$index} invalide : objet JSON attendu.");
                }
                $def = trim((string) ($item->def ?? ''));
                if ($def === '') {
                    throw new InvalidArgumentException("Entrée #{$index} invalide : la clé 'def' est obligatoire.");
                }
                if (!property_exists($item, 'value')) {
                    throw new InvalidArgumentException("Entrée #{$index} invalide : la clé 'value' est obligatoire.");
                }

                $field = isset($item->field) && $item->field !== '' ? (string) $item->field : null;
                $entries[] = [
                    'def' => $def,
                    'field' => $field,
                    'value' => $item->value,
                ];
            }

            return $entries;
        }

        $def = trim((string) ($defOption ?? ''));
        if ($def === '') {
            throw new InvalidArgumentException('Spécifiez --def et --value (mode unitaire), ou --file / --json (mode lot).');
        }
        if ($valueOption === null) {
            throw new InvalidArgumentException('L\'option --value est obligatoire en mode unitaire.');
        }

        $field = $fieldOption !== null && trim((string) $fieldOption) !== ''
            ? trim((string) $fieldOption)
            : null;

        return [[
            'def' => $def,
            'field' => $field,
            'value' => $valueOption,
        ]];
    }

    private function resolveFilePath(string $fileOption): string
    {
        if (is_file($fileOption)) {
            return $fileOption;
        }

        $baseRelative = base_path($fileOption);
        if (is_file($baseRelative)) {
            return $baseRelative;
        }

        throw new InvalidArgumentException("Fichier JSON introuvable : {$fileOption}");
    }

    /**
     * @param array{def: string, field: ?string, value: mixed} $entry
     */
    private function applyEntry(EModel $model, array $entry, int $index): EMetadatum
    {
        $defRef = $entry['def'];
        $definition = EMetadataDefinition::where('reference', $defRef)->first()
            ?? EMetadataDefinition::where('name', $defRef)->first();

        if (!$definition) {
            throw new InvalidArgumentException("Définition de métadonnée introuvable (entrée #{$index}) : {$defRef}");
        }

        $isFieldScoped = $definition->scope === MetadataScopeEnum::FIELD->value;
        $fieldInput = $entry['field'];
        $field = null;

        if ($isFieldScoped) {
            if ($fieldInput === null || $fieldInput === '') {
                throw new InvalidArgumentException("La définition '{$defRef}' a un scope 'field' et requiert --field (entrée #{$index}).");
            }

            $field = EDataField::where('e_model_id', $model->id)
                ->where('reference', $fieldInput)
                ->first()
                ?? EDataField::where('e_model_id', $model->id)
                    ->where('name', $fieldInput)
                    ->first();

            if (!$field) {
                throw new InvalidArgumentException("Champ '{$fieldInput}' introuvable sur le modèle {$model->name} (entrée #{$index}).");
            }
        } elseif ($fieldInput !== null && $fieldInput !== '') {
            throw new InvalidArgumentException("La définition '{$defRef}' a un scope '{$definition->scope}' et n'accepte pas --field (entrée #{$index}).");
        }

        $valueAttributes = $this->buildTypedValueAttributes($definition, $entry['value']);

        $probe = new EMetadatum([
            'e_model_id' => $isFieldScoped ? null : $model->id,
            'e_data_field_id' => $isFieldScoped ? $field->id : null,
            'e_metadata_definition_id' => $definition->id,
        ]);

        if ($isFieldScoped) {
            $probe->setRelation('eDataField', $field);
            $probe->setRelation('eModel', null);
        } else {
            $probe->setRelation('eModel', $model);
            $probe->setRelation('eDataField', null);
        }
        $probe->setRelation('eMetadataDefinition', $definition);

        $reference = $probe->generateReference();

        $matchAttributes = [
            'e_model_id' => $isFieldScoped ? null : $model->id,
            'e_data_field_id' => $isFieldScoped ? $field->id : null,
            'e_metadata_definition_id' => $definition->id,
        ];

        $attributes = array_merge($valueAttributes, [
            'reference' => $reference,
        ]);

        return EMetadatum::updateOrCreate($matchAttributes, $attributes);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildTypedValueAttributes(EMetadataDefinition $definition, mixed $rawValue): array
    {
        $attributes = array_fill_keys(self::VALUE_COLUMNS, null);
        $type = (string) $definition->type;

        switch ($type) {
            case FieldTypeEnum::STRING->value:
                $attributes['value_string'] = $rawValue === null ? null : (string) $rawValue;
                break;

            case FieldTypeEnum::TEXT->value:
                $attributes['value_text'] = $rawValue === null ? null : (string) $rawValue;
                break;

            case FieldTypeEnum::ENUM->value:
                $attributes['value_enum'] = $rawValue === null ? null : (string) $rawValue;
                break;

            case FieldTypeEnum::DATE->value:
                $attributes['value_date'] = $rawValue === null ? null : (string) $rawValue;
                break;

            case FieldTypeEnum::DATETIME->value:
                $attributes['value_datetime'] = $rawValue === null ? null : (string) $rawValue;
                break;

            case FieldTypeEnum::INTEGER->value:
                if ($rawValue === null || $rawValue === '') {
                    $attributes['value_integer'] = null;
                    break;
                }
                if (is_bool($rawValue) || filter_var($rawValue, FILTER_VALIDATE_INT) === false) {
                    throw new InvalidArgumentException("Valeur entière invalide pour '{$definition->reference}' : " . var_export($rawValue, true));
                }
                $attributes['value_integer'] = (int) $rawValue;
                break;

            case FieldTypeEnum::FLOAT->value:
                if ($rawValue === null || $rawValue === '') {
                    $attributes['value_float'] = null;
                    break;
                }
                if (is_bool($rawValue) || !is_numeric($rawValue)) {
                    throw new InvalidArgumentException("Valeur décimale invalide pour '{$definition->reference}' : " . var_export($rawValue, true));
                }
                $attributes['value_float'] = (float) $rawValue;
                break;

            case FieldTypeEnum::BOOLEAN->value:
                if ($rawValue === null || $rawValue === '') {
                    $attributes['value_boolean'] = null;
                    break;
                }
                $parsedBool = filter_var($rawValue, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($parsedBool === null) {
                    throw new InvalidArgumentException("Valeur booléenne invalide pour '{$definition->reference}' : " . var_export($rawValue, true));
                }
                $attributes['value_boolean'] = $parsedBool;
                break;

            case FieldTypeEnum::JSON->value:
                if ($rawValue === null) {
                    $attributes['value_json'] = null;
                    break;
                }
                if (is_string($rawValue)) {
                    $decoded = json_decode($rawValue, false);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        throw new InvalidArgumentException("JSON invalide pour '{$definition->reference}' : " . json_last_error_msg());
                    }
                    $attributes['value_json'] = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                } else {
                    $attributes['value_json'] = json_encode($rawValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
                break;

            default:
                throw new InvalidArgumentException("Type de métadonnée non pris en charge : {$type}");
        }

        return $attributes;
    }
}
