<?php

namespace Modules\PkgSessions\Services\Traits\SessionFormation;

use App\Helpers\TextHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgCompetences\App\Enums\TypeChapitreEnum;
use Modules\PkgCompetences\App\Enums\TypeUaEnum;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\Competence;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\Module;
use Modules\PkgSessions\Models\AlignementUa;
use Modules\PkgSessions\Models\SessionFormation;

trait SessionFormationWebImportTrait
{
    public function getWebImportSources(): array
    {
        return $this->webImportSources;
    }

    public function previewWebImport(string $niveau): array
    {
        [$source, $filiere, $datasets] = $this->resolveWebImportContext($niveau);
        $toAdd = [];
        $toUpdate = [];
        $errors = [];
        $csvRefs = [];
        $plannedRefs = [];

        foreach ($this->webImportSchemas() as $key => $schema) {
            $refs = [];
            $requiredCols = $this->getRequiredTableColumns($schema['model']);
            foreach ($datasets[$key] ?? [] as $entry) {
                $line = $entry['line'];
                $row = $entry['data'];
                $ref = trim((string) ($row['reference'] ?? ''));
                if ($ref === '') {
                    $errors[] = ['file' => $schema['file'], 'line' => $line, 'reference' => '-', 'message' => "La colonne 'reference' est vide."];
                    continue;
                }
                if (isset($refs[$ref])) {
                    $errors[] = ['file' => $schema['file'], 'line' => $line, 'reference' => $ref, 'message' => "Doublon de référence '{$ref}' (déjà présent à la ligne {$refs[$ref]})."];
                    continue;
                }
                $refs[$ref] = $line;
                $plannedRefs[$schema['model']][$ref] = true;
                [$payload, $rowErrors] = $this->buildValidatedPayload($row, $schema, $requiredCols, $plannedRefs, $line, $ref);
                array_push($errors, ...$rowErrors);

                $existing = $schema['model']::where('reference', $ref)->first();
                if (!$existing) {
                    $toAdd[] = ['entity' => $schema['label'], 'key' => $key, 'reference' => $ref, 'code' => (string) ($row['code'] ?? ''), 'label' => (string) ($row['titre'] ?? $row['nom'] ?? $ref)];
                    continue;
                }
                $changes = $this->computeWebImportChanges($existing, $payload, $schema);
                if (!empty($changes)) {
                    $toUpdate[] = ['entity' => $schema['label'], 'key' => $key, 'id' => $existing->id, 'reference' => $ref, 'code' => (string) ($row['code'] ?? $existing->code ?? ''), 'label' => (string) ($row['titre'] ?? $row['nom'] ?? $existing), 'changes' => $changes];
                }
            }
            $csvRefs[$key] = $refs;
        }

        $obsolete = $this->collectObsoleteWebImportItems($filiere, (int) $source['niveau'], $csvRefs);
        $toDelete = array_map(static function (array $item) {
            unset($item['model']);
            return $item;
        }, $obsolete);
        $blockedSessions = count(array_filter($toDelete, static fn (array $item) => $item['key'] === 'sessionFormation' && !$item['can_delete']));

        return [
            'niveau' => $niveau,
            'source' => $source,
            'filiere' => $filiere,
            'summary' => ['to_add' => count($toAdd), 'to_update' => count($toUpdate), 'to_delete' => count(array_filter($toDelete, static fn (array $item) => $item['can_delete'])), 'blocked_sessions' => $blockedSessions, 'errors' => count($errors)],
            'to_add' => $toAdd,
            'to_update' => $toUpdate,
            'to_delete' => $toDelete,
            'errors' => $errors,
        ];
    }

    public function applyWebImport(string $niveau): array
    {
        [$source, $filiere, $datasets] = $this->resolveWebImportContext($niveau);

        return DB::transaction(function () use ($datasets, $filiere, $source) {
            $added = 0;
            $updated = 0;
            $csvRefs = [];

            foreach ($this->webImportSchemas() as $key => $schema) {
                $refs = [];
                foreach ($datasets[$key] ?? [] as $entry) {
                    $line = $entry['line'];
                    $row = $entry['data'];
                    $ref = trim((string) ($row['reference'] ?? ''));
                    if ($ref === '') {
                        throw new BlException("Erreur dans {$schema['file']} à la ligne {$line} : la colonne 'reference' est vide.");
                    }
                    $refs[$ref] = true;
                    [$payload] = $this->buildValidatedPayload($row, $schema, [], [], $line, $ref);
                    $existing = $schema['model']::where('reference', $ref)->first();

                    try {
                        if (!$existing) {
                            $schema['model']::create($payload);
                            $added++;
                        } elseif (!empty($this->computeWebImportChanges($existing, $payload, $schema))) {
                            $existing->update($payload);
                            $updated++;
                        }
                    } catch (\Throwable $e) {
                        throw new BlException("Erreur dans {$schema['file']} à la ligne {$line} (référence : {$ref}) : " . $e->getMessage());
                    }
                }
                $csvRefs[$key] = $refs;
            }

            $obsolete = $this->collectObsoleteWebImportItems($filiere, (int) $source['niveau'], $csvRefs);
            $deleted = 0;
            $skippedSessions = 0;
            foreach (['alignementUa', 'sessionFormation', 'chapitre', 'uniteApprentissage'] as $deleteKey) {
                foreach ($obsolete as $item) {
                    if ($item['key'] !== $deleteKey) {
                        continue;
                    }
                    if (!$item['can_delete']) {
                        $skippedSessions++;
                        continue;
                    }
                    $item['model']->delete();
                    $deleted++;
                }
            }

            return ['added' => $added, 'updated' => $updated, 'deleted' => $deleted, 'skipped_sessions' => $skippedSessions];
        });
    }

    protected function resolveWebImportContext(string $niveau): array
    {
        $sources = $this->getWebImportSources();
        if (!isset($sources[$niveau])) {
            throw new BlException("Niveau d'import Web inconnu : {$niveau}");
        }
        $source = $sources[$niveau];
        $filiere = Filiere::where('code', $source['filiere_code'])->orWhere('reference', $source['filiere_code'])->first();
        if (!$filiere) {
            throw new BlException("Filière introuvable pour le code : {$source['filiere_code']}");
        }
        return [$source, $filiere, $this->fetchWebImportDatasets($source['base_url'])];
    }

    protected function fetchWebImportDatasets(string $baseUrl): array
    {
        $normalizedBase = rtrim($baseUrl, '/') . '/';
        $datasets = [];
        foreach ($this->webImportSchemas() as $key => $schema) {
            $url = $normalizedBase . $schema['file'];
            $response = Http::timeout(20)->get($url);
            if (!$response->successful()) {
                throw new BlException("Impossible de télécharger {$schema['file']} depuis {$url} (HTTP {$response->status()}).");
            }
            $datasets[$key] = $this->parseCsvString((string) $response->body());
        }
        return $datasets;
    }

    protected function parseCsvString(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            return [];
        }
        $headers = array_map(static fn ($h) => trim((string) $h), $headers);
        $rows = [];
        $lineNumber = 1;
        while (($data = fgetcsv($handle)) !== false) {
            $lineNumber++;
            if (count($data) === 1 && trim((string) ($data[0] ?? '')) === '') {
                continue;
            }
            $padded = array_pad($data, count($headers), null);
            $rows[] = ['line' => $lineNumber, 'data' => array_combine($headers, array_slice($padded, 0, count($headers)))];
        }
        fclose($handle);
        return $rows;
    }

    protected function getRequiredTableColumns(string $modelClass): array
    {
        try {
            $table = (new $modelClass())->getTable();
            $columns = DB::select("SHOW COLUMNS FROM `{$table}`");
            $required = [];
            foreach ($columns as $col) {
                $name = $col->Field ?? '';
                if (($col->Null ?? '') === 'NO' && ($col->Default ?? null) === null && ($col->Extra ?? '') !== 'auto_increment' && !in_array($name, ['id', 'created_at', 'updated_at'], true)) {
                    $required[] = $name;
                }
            }
            return $required;
        } catch (\Throwable) {
            return [];
        }
    }

    protected function buildValidatedPayload(array $row, array $schema, array $requiredCols, array $plannedRefs, int $line, string $ref): array
    {
        $payload = [];
        $errors = [];
        foreach ($schema['fields'] as $field) {
            $val = $row[$field] ?? null;
            $payload[$field] = ($val !== null && $val !== '') ? $val : ($schema['defaults'][$field] ?? null);
            if ($payload[$field] !== null && isset($schema['enums'][$field]) && !in_array($payload[$field], $schema['enums'][$field], true)) {
                $errors[] = ['file' => $schema['file'], 'line' => $line, 'reference' => $ref, 'message' => "Valeur invalide '{$payload[$field]}' pour '{$field}'."];
            }
        }
        if ($schema['model'] === SessionFormation::class) {
            foreach (['description_prototype', 'description_projet'] as $richField) {
                if (isset($payload[$richField]) && is_string($payload[$richField])) {
                    $payload[$richField] = TextHelper::markdownToRichHtml($payload[$richField]);
                }
            }
        }
        foreach ($schema['relations'] as $csvCol => [$targetCol, $relModel]) {
            $relRef = trim((string) ($row[$csvCol] ?? ''));
            $relId = $relRef !== '' ? $relModel::where('reference', $relRef)->value('id') : null;
            $payload[$targetCol] = $relId;
            if ($relRef !== '' && $relId === null && !isset($plannedRefs[$relModel][$relRef])) {
                $errors[] = ['file' => $schema['file'], 'line' => $line, 'reference' => $ref, 'message' => "Référence parente '{$csvCol}' introuvable : '{$relRef}'."];
            }
        }
        foreach ($requiredCols as $reqCol) {
            if (!array_key_exists($reqCol, $payload) || $payload[$reqCol] !== null) {
                continue;
            }
            $csvCol = array_search($reqCol, array_column($schema['relations'], 0), true);
            if ($csvCol !== false) {
                $relKeys = array_keys($schema['relations']);
                $csvRef = trim((string) ($row[$relKeys[$csvCol]] ?? ''));
                $relModel = $schema['relations'][$relKeys[$csvCol]][1];
                if ($csvRef !== '' && isset($plannedRefs[$relModel][$csvRef])) {
                    continue;
                }
            }
            $errors[] = ['file' => $schema['file'], 'line' => $line, 'reference' => $ref, 'message' => "La colonne obligatoire '{$reqCol}' est vide (ne peut pas être nulle)."];
        }
        return [$payload, $errors];
    }

    protected function computeWebImportChanges(Model $existing, array $payload, array $schema): array
    {
        $changes = [];
        foreach (array_merge($schema['fields'], array_column($schema['relations'], 0)) as $field) {
            if ($field === 'reference') {
                continue;
            }
            $oldStr = (string) ($existing->getAttribute($field) ?? '');
            $newStr = (string) ($payload[$field] ?? '');
            if ($oldStr !== $newStr) {
                $changes[] = ['field' => $field, 'old' => $oldStr, 'new' => $newStr];
            }
        }
        return $changes;
    }

    protected function collectObsoleteWebImportItems(Filiere $filiere, int $niveau, array $csvRefs): array
    {
        $items = [];
        $alignements = AlignementUa::whereHas('sessionFormation', fn ($q) => $q->where('filiere_id', $filiere->id))->whereHas('uniteApprentissage', fn ($q) => $q->where('code', 'LIKE', "UA.{$niveau}%"))->get();
        foreach ($alignements as $a) {
            if (!empty($a->reference) && !isset($csvRefs['alignementUa'][$a->reference])) {
                $items[] = $this->makeDeleteItem('Alignement UA', 'alignementUa', $a, '', "Alignement {$a->reference}");
            }
        }
        $sessions = SessionFormation::where('filiere_id', $filiere->id)->where(function ($q) use ($niveau, $filiere) {
            $q->where('code', 'LIKE', "%-N{$niveau}-%")->orWhereHas('alignementUas.uniteApprentissage', fn ($ua) => $ua->where('code', 'LIKE', "UA.{$niveau}%"));
            if ($niveau === 1 && strtoupper((string) $filiere->code) === 'DWB') {
                $q->orWhere('code', 'LIKE', 'DWB-%');
            }
        })->withCount('projets')->get();
        foreach ($sessions as $s) {
            if (!empty($s->reference) && !isset($csvRefs['sessionFormation'][$s->reference])) {
                $items[] = $this->makeDeleteItem('Session de formation', 'sessionFormation', $s, (string) $s->code, (string) ($s->titre ?: $s->reference), (int) ($s->projets_count ?? 0));
            }
        }
        $chapitres = Chapitre::whereHas('uniteApprentissage.microCompetence.competence.module', fn ($q) => $q->where('filiere_id', $filiere->id))->where(fn ($q) => $q->where('code', 'LIKE', "T.{$niveau}%")->orWhereHas('uniteApprentissage', fn ($ua) => $ua->where('code', 'LIKE', "UA.{$niveau}%")))->get();
        foreach ($chapitres as $c) {
            if (!empty($c->reference) && !isset($csvRefs['chapitre'][$c->reference])) {
                $items[] = $this->makeDeleteItem('Chapitre', 'chapitre', $c, (string) $c->code, (string) $c->nom);
            }
        }
        $uas = UniteApprentissage::whereHas('microCompetence.competence.module', fn ($q) => $q->where('filiere_id', $filiere->id))->where('code', 'LIKE', "UA.{$niveau}%")->get();
        foreach ($uas as $u) {
            if (!empty($u->reference) && !isset($csvRefs['uniteApprentissage'][$u->reference])) {
                $items[] = $this->makeDeleteItem("Unité d'apprentissage", 'uniteApprentissage', $u, (string) $u->code, (string) $u->nom);
            }
        }
        return $items;
    }

    protected function makeDeleteItem(string $entity, string $key, Model $model, string $code, string $label, int $projetsCount = 0): array
    {
        return ['entity' => $entity, 'key' => $key, 'id' => $model->id, 'reference' => (string) $model->getAttribute('reference'), 'code' => $code, 'label' => $label, 'projets_count' => $projetsCount, 'can_delete' => $projetsCount === 0, 'model' => $model];
    }

    protected function webImportSchemas(): array
    {
        return [
            'competence' => ['file' => 'competences.csv', 'label' => 'Compétence', 'model' => Competence::class, 'fields' => ['code', 'mini_code', 'nom', 'description', 'reference'], 'relations' => ['module_reference' => ['module_id', Module::class]]],
            'microCompetence' => ['file' => 'microCompetences.csv', 'label' => 'Micro-compétence', 'model' => MicroCompetence::class, 'fields' => ['ordre', 'code', 'titre', 'sous_titre', 'lien', 'description', 'reference'], 'relations' => ['competence_reference' => ['competence_id', Competence::class]]],
            'uniteApprentissage' => ['file' => 'uniteApprentissages.csv', 'label' => "Unité d'apprentissage", 'model' => UniteApprentissage::class, 'fields' => ['ordre', 'code', 'type_ua', 'nom', 'lien', 'description', 'reference'], 'defaults' => ['type_ua' => TypeUaEnum::DEFAULT], 'enums' => ['type_ua' => TypeUaEnum::values()], 'relations' => ['micro_competence_reference' => ['micro_competence_id', MicroCompetence::class]]],
            'chapitre' => ['file' => 'chapitres.csv', 'label' => 'Chapitre', 'model' => Chapitre::class, 'fields' => ['ordre', 'code', 'nom', 'duree_en_heure', 'isOfficiel', 'lien', 'description', 'reference', 'is_imitation_ua', 'etape', 'type_chapitre'], 'defaults' => ['type_chapitre' => TypeChapitreEnum::DEFAULT], 'enums' => ['type_chapitre' => TypeChapitreEnum::values()], 'relations' => ['unite_apprentissage_reference' => ['unite_apprentissage_id', UniteApprentissage::class], 'formateur_reference' => ['formateur_id', Formateur::class]]],
            'sessionFormation' => ['file' => 'sessionFormation.csv', 'label' => 'Session de formation', 'model' => SessionFormation::class, 'fields' => ['ordre', 'titre', 'code', 'thematique', 'objectifs_pedagogique', 'titre_prototype', 'description_prototype', 'contraintes_prototype', 'titre_projet', 'description_projet', 'contraintes_projet', 'remarques', 'date_debut', 'date_fin', 'jour_feries_vacances', 'reference'], 'relations' => ['filiere_reference' => ['filiere_id', Filiere::class], 'annee_formation_reference' => ['annee_formation_id', AnneeFormation::class]]],
            'alignementUa' => ['file' => 'alignementUa.csv', 'label' => 'Alignement UA', 'model' => AlignementUa::class, 'fields' => ['ordre', 'description', 'reference'], 'relations' => ['unite_apprentissage_reference' => ['unite_apprentissage_id', UniteApprentissage::class], 'session_formation_reference' => ['session_formation_id', SessionFormation::class]]],
        ];
    }
}
