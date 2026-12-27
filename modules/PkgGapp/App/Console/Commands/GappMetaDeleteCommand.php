<?php

namespace Modules\PkgGapp\App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\PkgGapp\App\Enums\MetadataScopeEnum;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;

class GappMetaDeleteCommand extends Command
{
    protected $signature = 'gapp:meta-delete
        {--model= : Nom ou référence du modèle cible}
        {--def= : Référence de la définition de métadonnée (mode unitaire)}
        {--field= : Nom ou référence du champ cible (optionnel, mode unitaire)}
        {--file= : Chemin vers un fichier JSON contenant un tableau d\'entrées (mode lot)}
        {--json= : Chaîne JSON contenant un tableau d\'entrées (mode lot)}';

    protected $description = 'Supprime directement des métadonnées Gapp (e_metadata) sans déclencher make:crud ni meta:export.';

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

        $deleted = 0;
        $notFound = 0;

        try {
            DB::transaction(function () use ($model, $entries, &$deleted, &$notFound) {
                foreach ($entries as $index => $entry) {
                    $count = $this->deleteEntry($model, $entry, $index);
                    if ($count > 0) {
                        $deleted += $count;
                    } else {
                        $notFound++;
                    }
                }
            });
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info(sprintf(
            'Métadonnées supprimées pour %s : %d supprimée(s), %d non trouvée(s).',
            $model->name,
            $deleted,
            $notFound
        ));

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{def: string, field: ?string}>
     */
    private function resolveEntries(): array
    {
        $fileOption = $this->option('file');
        $jsonOption = $this->option('json');
        $defOption = $this->option('def');
        $fieldOption = $this->option('field');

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

                $field = isset($item->field) && $item->field !== '' ? trim((string) $item->field) : null;
                $entries[] = [
                    'def' => $def,
                    'field' => $field,
                ];
            }

            return $entries;
        }

        $def = trim((string) ($defOption ?? ''));
        if ($def === '') {
            throw new InvalidArgumentException('Spécifiez --def (mode unitaire), ou --file / --json (mode lot).');
        }

        $field = $fieldOption !== null && trim((string) $fieldOption) !== ''
            ? trim((string) $fieldOption)
            : null;

        return [[
            'def' => $def,
            'field' => $field,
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
     * @param array{def: string, field: ?string} $entry
     */
    private function deleteEntry(EModel $model, array $entry, int $index): int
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

        $query = EMetadatum::where('e_metadata_definition_id', $definition->id);

        if ($isFieldScoped) {
            $query->whereNull('e_model_id')
                ->where('e_data_field_id', $field->id);
        } else {
            $query->where('e_model_id', $model->id)
                ->whereNull('e_data_field_id');
        }

        return $query->delete();
    }
}
