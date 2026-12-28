<?php

namespace Modules\PkgGapp\Services;

use Illuminate\Support\Carbon;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\YamlRecord;
use Modules\PkgGapp\Services\Base\BaseFicheIaDirectiveService;
use Modules\PkgGapp\Services\VsDirectives\IaDirectiveProcessorService;
use Symfony\Component\Yaml\Yaml;

/**
 * Service métier FicheIaDirective — encapsule seul la persistance des fiches d'échange IA
 * (`gapp/fiches-ia/<REF>.yaml`), gère la suppression libre d'un message envoyé et la détection
 * asynchrone d'une réponse déposée par l'Agent IA (ex. Antigravity).
 *
 * @gapp-custom-validated: 2026-12-28 | Stockage 1 fichier par fiche IA + cycle asynchrone
 * @gapp-version V3
 */
class FicheIaDirectiveService extends BaseFicheIaDirectiveService
{
    public const ALLOWED_SCOPES = ['project', 'entity', 'attribute', 'relation'];
    public const ALLOWED_TYPES = ['directives', 'custom_ui', 'mixte'];
    public const ALLOWED_STATUTS = ['en_attente_ia', 'repondue', 'appliquee'];

    private ?string $customStorageDir = null;

    public function setStorageDir(?string $dir): void
    {
        $this->customStorageDir = $dir !== null ? rtrim($dir, "\\/") : null;
    }

    protected function getFichesDir(): string
    {
        return $this->customStorageDir ?? base_path('gapp/fiches-ia');
    }

    /**
     * Charge toutes les fiches IA depuis `gapp/fiches-ia/*.yaml` (triées de la plus récente à la plus ancienne).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function loadRawItems(): array
    {
        $dir = $this->getFichesDir();
        if (!is_dir($dir)) {
            return [];
        }

        $files = glob($dir . DIRECTORY_SEPARATOR . '*.yaml') ?: [];
        $rows = [];

        foreach ($files as $file) {
            try {
                $parsed = Yaml::parseFile($file);
            } catch (\Throwable) {
                continue;
            }
            if (!is_array($parsed) || empty($parsed['id'])) {
                continue;
            }

            $statut = (string) ($parsed['statut'] ?? 'en_attente_ia');
            $reponse = $this->stringifyField($parsed['reponse_ia'] ?? '');
            if ($statut === 'en_attente_ia' && trim($reponse) !== '') {
                $statut = 'repondue';
                if (empty($parsed['answered_at'])) {
                    $parsed['answered_at'] = Carbon::createFromTimestamp(filemtime($file) ?: time())->format('Y-m-d H:i:s');
                }
            }

            $rows[] = [
                'id' => (int) $parsed['id'],
                'reference' => (string) ($parsed['reference'] ?? ('FICHE-IA-' . str_pad((string) $parsed['id'], 3, '0', STR_PAD_LEFT))),
                'gapp_entity_id' => !empty($parsed['gapp_entity_id']) ? (int) $parsed['gapp_entity_id'] : null,
                'scope' => (string) ($parsed['scope'] ?? 'entity'),
                'target_key' => (string) ($parsed['target_key'] ?? ''),
                'type_demande' => (string) ($parsed['type_demande'] ?? 'mixte'),
                'statut' => $statut,
                'demande_concepteur' => (string) ($parsed['demande_concepteur'] ?? ''),
                'contexte_snapshot' => $this->stringifyField($parsed['contexte_snapshot'] ?? ''),
                'reponse_ia' => $reponse,
                'custom_work_approvals' => $this->stringifyField($parsed['custom_work_approvals'] ?? ''),
                'sent_at' => (string) ($parsed['sent_at'] ?? ''),
                'answered_at' => (string) ($parsed['answered_at'] ?? ''),
                'applied_at' => (string) ($parsed['applied_at'] ?? ''),
                '_file_path' => $file,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => ((int) $b['id']) <=> ((int) $a['id']));

        return $rows;
    }

    /**
     * Crée une nouvelle fiche IA avec référence auto, horodatage d'envoi et contexte auto-assemblé.
     */
    public function create(array|object $data): YamlRecord
    {
        $payload = is_object($data) ? (array) $data : $data;
        $demande = trim((string) ($payload['demande_concepteur'] ?? ''));
        if ($demande === '') {
            throw new BlException(__('La demande du concepteur est obligatoire.'));
        }

        $scope = trim((string) ($payload['scope'] ?? 'entity')) ?: 'entity';
        if (!in_array($scope, self::ALLOWED_SCOPES, true)) {
            throw new BlException(__('Portée invalide (:scope).', ['scope' => $scope]));
        }

        $type = trim((string) ($payload['type_demande'] ?? 'mixte')) ?: 'mixte';
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            throw new BlException(__('Type de demande invalide (:type).', ['type' => $type]));
        }

        $entityId = !empty($payload['gapp_entity_id']) ? (int) $payload['gapp_entity_id'] : null;
        $targetKey = trim((string) ($payload['target_key'] ?? ''));
        $existing = $this->loadRawItems();
        $nextId = empty($existing) ? 1 : (max(array_map(static fn (array $r) => (int) $r['id'], $existing)) + 1);
        $reference = trim((string) ($payload['reference'] ?? ''))
            ?: ('FICHE-IA-' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT));

        $contextSnapshot = (string) ($payload['contexte_snapshot'] ?? '');
        if ($contextSnapshot === '') {
            $contextSnapshot = app(IaDirectiveProcessorService::class)->buildContextSnapshot($entityId, $scope, $targetKey);
        }

        $record = [
            'id' => $nextId,
            'reference' => $reference,
            'gapp_entity_id' => $entityId,
            'scope' => $scope,
            'target_key' => $targetKey,
            'type_demande' => $type,
            'statut' => 'en_attente_ia',
            'demande_concepteur' => $demande,
            'contexte_snapshot' => $contextSnapshot,
            'reponse_ia' => (string) ($payload['reponse_ia'] ?? ''),
            'custom_work_approvals' => (string) ($payload['custom_work_approvals'] ?? ''),
            'sent_at' => now()->format('Y-m-d H:i:s'),
            'answered_at' => '',
            'applied_at' => '',
        ];

        $this->writeFicheFile($record);

        return $this->hydrateRecord($record);
    }

    /**
     * Met à jour une fiche IA (édition du message, enregistrement réponse IA ou approbations custom_work).
     */
    public function update(int|string|object $idOrItem, array $data): YamlRecord
    {
        $id = is_object($idOrItem) && method_exists($idOrItem, 'getKey')
            ? (int) $idOrItem->getKey()
            : (int) $idOrItem;

        $found = null;
        foreach ($this->loadRawItems() as $row) {
            if ((int) $row['id'] === $id) {
                $found = $row;
                break;
            }
        }
        if (!$found) {
            throw new BlException(__('Fiche IA introuvable (:id).', ['id' => $id]));
        }

        $filePath = $found['_file_path'] ?? null;
        unset($found['_file_path']);

        foreach (['gapp_entity_id', 'scope', 'target_key', 'type_demande', 'statut', 'demande_concepteur', 'contexte_snapshot', 'reponse_ia', 'custom_work_approvals', 'answered_at', 'applied_at'] as $field) {
            if (array_key_exists($field, $data)) {
                $found[$field] = $field === 'gapp_entity_id'
                    ? (!empty($data[$field]) ? (int) $data[$field] : null)
                    : $this->stringifyField($data[$field]);
            }
        }

        if ($found['statut'] === 'en_attente_ia' && trim((string) $found['reponse_ia']) !== '') {
            $found['statut'] = 'repondue';
            if (empty($found['answered_at'])) {
                $found['answered_at'] = now()->format('Y-m-d H:i:s');
            }
        }

        $this->writeFicheFile($found, is_string($filePath) ? $filePath : null);

        return $this->hydrateRecord($found);
    }

    /**
     * Supprime immédiatement une fiche IA (et son fichier sur disque) lorsque le concepteur retire son message.
     */
    public function destroy(int|string $id): bool
    {
        $targetId = (int) $id;
        foreach ($this->loadRawItems() as $row) {
            if ((int) $row['id'] === $targetId) {
                $file = (string) ($row['_file_path'] ?? '');
                if ($file !== '' && is_file($file)) {
                    @unlink($file);
                }
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $record
     */
    protected function writeFicheFile(array $record, ?string $existingPath = null): void
    {
        $dir = $this->getFichesDir();
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new BlException(__('Impossible de créer le dossier des fiches IA (:dir).', ['dir' => $dir]));
        }

        $safeRef = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $record['reference']);
        $filePath = $existingPath ?: ($dir . DIRECTORY_SEPARATOR . "{$safeRef}.yaml");
        $header = "# Fiche IA Directive ({$record['reference']}) — Échange asynchrone Concepteur <-> Agent IA\n";
        $body = Yaml::dump($record, 6, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK);
        file_put_contents($filePath, $header . $body);
    }

    protected function stringifyField(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_array($value)) {
            return Yaml::dump($value, 6, 2);
        }

        return (string) $value;
    }

    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();
        foreach ($this->fieldsFilterable as &$f) {
            if (($f['field'] ?? '') === 'statut') {
                $f['options'] = [
                    ['id' => 'en_attente_ia', 'label' => __('En attente IA')],
                    ['id' => 'repondue', 'label' => __('Réponse reçue')],
                    ['id' => 'appliquee', 'label' => __('Appliquée')],
                ];
            } elseif (($f['field'] ?? '') === 'type_demande') {
                $f['options'] = [
                    ['id' => 'directives', 'label' => __('Directives Gapp')],
                    ['id' => 'custom_ui', 'label' => __('Personnalisation UI / CRUD')],
                    ['id' => 'mixte', 'label' => __('Mixte (Directives + Custom)')],
                ];
            } elseif (($f['field'] ?? '') === 'scope') {
                $f['options'] = [
                    ['id' => 'project', 'label' => __('Projet')],
                    ['id' => 'entity', 'label' => __('Entité')],
                    ['id' => 'attribute', 'label' => __('Attribut')],
                    ['id' => 'relation', 'label' => __('Relation')],
                ];
            }
        }
        unset($f);
    }
}
