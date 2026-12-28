<?php

namespace Modules\PkgGapp\Services\VsDirectives;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Services\CatalogueDirectiveService;
use Modules\PkgGapp\Services\FicheIaDirectiveService;
use Modules\PkgGapp\Services\GappAppliedDirectiveService;
use Modules\PkgGapp\Services\GappAttributeService;
use Modules\PkgGapp\Services\GappEntityService;
use Modules\PkgGapp\Services\GappRelationService;
use Symfony\Component\Yaml\Yaml;

/**
 * Processeur métier de `FicheIaDirective` : assemble le contexte technique d'une entité
 * et applique les réponses IA (6 sections) EXCLUSIVEMENT via la Couche Services CRUD Native.
 */
class IaDirectiveProcessorService
{
    public function __construct(
        private readonly GappEntityService $entityService,
        private readonly GappAttributeService $attributeService,
        private readonly GappRelationService $relationService,
        private readonly GappAppliedDirectiveService $appliedDirectiveService,
        private readonly CatalogueDirectiveService $catalogueService,
        private readonly DirectiveValidationService $validationService,
        private readonly PendingGenerationService $pendingService,
        private readonly CrudCustomizationAuditService $auditService,
    ) {
    }

    /**
     * Assemble un instantané structuré de l'entité (attributs, relations, directives actives, audit custom)
     * en interrogeant uniquement les Services CRUD Native.
     */
    public function buildContextSnapshot(?int $entityId, string $scope, ?string $targetKey = null): string
    {
        $snapshot = [
            'scope' => $scope,
            'target_key' => $targetKey ?: null,
            'contrat_reponse_attendu' => [
                'arbitrage' => 'Synthèse courte + Niveau Gapp (1 à 4)',
                'attributes_patch' => 'Optionnel : liste de champs calculables/YAML à créer ou modifier',
                'directives_patch' => ['set' => 'Liste [{scope, target_key, slug, value, motif}]', 'unset' => 'Liste [{scope, target_key, slug, motif}]'],
                'custom_work' => 'Liste [{id, layer, path, action, description, approved}]',
                'gapp3_gaps' => 'Directives du catalogue non implémentées détectées',
                'cli_steps' => 'Commandes CLI recommandées',
            ],
        ];

        if ($entityId) {
            $entity = $this->entityService->find($entityId);
            if ($entity) {
                $snapshot['entity'] = [
                    'id' => (int) $entity['id'],
                    'name' => (string) $entity['name'],
                    'package_name' => (string) $entity['package_name'],
                    'table_name' => (string) ($entity['table_name'] ?? ''),
                    'generation' => (string) ($entity['generation'] ?? ''),
                    'storage_driver' => (string) ($entity['storage_driver'] ?? 'sql'),
                ];
                $snapshot['attributes'] = $this->attributeService->all()
                    ->filter(static fn ($a) => (int) ($a['gapp_entity_id'] ?? 0) === $entityId)
                    ->map(static fn ($a) => [
                        'name' => (string) $a['name'],
                        'type' => (string) ($a['data_type'] ?? 'String'),
                        'table_visible' => (bool) ($a['table_visible'] ?? false),
                        'required' => (bool) ($a['required'] ?? false),
                    ])
                    ->values()
                    ->all();
                $snapshot['relations'] = $this->relationService->all()
                    ->filter(static fn ($r) => (int) ($r['gapp_entity_id'] ?? 0) === $entityId)
                    ->map(static fn ($r) => [
                        'key' => (string) $r['key'],
                        'type' => (string) ($r['type'] ?? ''),
                        'target' => (string) ($r['target'] ?? ''),
                        'display' => (string) ($r['display'] ?? ''),
                    ])
                    ->values()
                    ->all();
                $snapshot['active_directives'] = $this->appliedDirectiveService->all()
                    ->filter(static fn ($d) => (int) ($d['gapp_entity_id'] ?? 0) === $entityId)
                    ->map(static fn ($d) => [
                        'scope' => (string) $d['scope'],
                        'target_key' => (string) ($d['target_key'] ?? ''),
                        'reference' => (string) ($d['reference'] ?? ''),
                        'value' => $d['value'] ?? null,
                    ])
                    ->values()
                    ->all();

                try {
                    $audit = $this->auditService->inspectEntity($entityId);
                    $snapshot['audit'] = [
                        'custom_view_count' => $audit['custom_view_count'],
                        'custom_code_count' => $audit['custom_code_count'],
                        'unlocked_count' => $audit['unlocked_count'],
                        'files' => array_column($audit['files'], 'path'),
                    ];
                } catch (\Throwable) {
                    // Audit facultatif
                }
            }
        }

        return Yaml::dump($snapshot, 5, 2);
    }

    /**
     * Parse la réponse IA structurée (YAML ou JSON) en 6 sections normalisées.
     *
     * @return array<string, mixed>|null
     */
    public function parseResponse(?string $rawResponse): ?array
    {
        $raw = trim((string) $rawResponse);
        if ($raw === '') {
            return null;
        }

        $parsed = json_decode($raw, true);
        if (!is_array($parsed)) {
            try {
                $parsed = Yaml::parse($raw);
            } catch (\Throwable $e) {
                return ['parse_error' => $e->getMessage()];
            }
        }

        if (!is_array($parsed)) {
            return ['parse_error' => 'Format de réponse IA non structuré (attendu : YAML ou JSON).'];
        }

        $patch = is_array($parsed['directives_patch'] ?? null) ? $parsed['directives_patch'] : [];

        return [
            'arbitrage' => (string) ($parsed['arbitrage'] ?? ''),
            'attributes_patch' => is_array($parsed['attributes_patch'] ?? null) ? array_values($parsed['attributes_patch']) : [],
            'directives_patch' => [
                'set' => is_array($patch['set'] ?? null) ? array_values($patch['set']) : [],
                'unset' => is_array($patch['unset'] ?? null) ? array_values($patch['unset']) : [],
            ],
            'custom_work' => is_array($parsed['custom_work'] ?? null) ? array_values($parsed['custom_work']) : [],
            'gapp3_gaps' => is_array($parsed['gapp3_gaps'] ?? null) ? array_values($parsed['gapp3_gaps']) : [],
            'cli_steps' => is_array($parsed['cli_steps'] ?? null) ? array_values($parsed['cli_steps']) : [],
        ];
    }

    /**
     * Applique `attributes_patch` et `directives_patch` d'une `FicheIaDirective` via les Services CRUD Native.
     *
     * @return array<string, mixed>
     */
    public function applyFicheResponse(int $ficheId, FicheIaDirectiveService $ficheService): array
    {
        $fiche = $ficheService->find($ficheId);
        if (!$fiche) {
            throw new BlException(__('Fiche IA introuvable (:id).', ['id' => $ficheId]));
        }

        $parsed = $this->parseResponse((string) ($fiche['reponse_ia'] ?? ''));
        if (!$parsed || !empty($parsed['parse_error'])) {
            throw new BlException(__('Réponse IA absente ou invalide : :err', [
                'err' => $parsed['parse_error'] ?? 'vide',
            ]));
        }

        $entityId = !empty($fiche['gapp_entity_id']) ? (int) $fiche['gapp_entity_id'] : null;
        $entity = $entityId ? $this->entityService->find($entityId) : null;
        $appliedCount = 0;
        $removedCount = 0;

        foreach ($parsed['attributes_patch'] as $attrPatch) {
            if (!is_array($attrPatch) || empty($attrPatch['name']) || !$entityId) {
                continue;
            }
            $existingAttr = $this->attributeService->all()
                ->first(static fn ($a) => (int) ($a['gapp_entity_id'] ?? 0) === $entityId && ($a['name'] ?? '') === $attrPatch['name']);
            if ($existingAttr) {
                $this->attributeService->update((int) $existingAttr['id'], $attrPatch);
            } else {
                $this->attributeService->create(array_merge($attrPatch, ['gapp_entity_id' => $entityId]));
            }
            $appliedCount++;
        }

        foreach ($parsed['directives_patch']['set'] as $item) {
            if (!is_array($item) || empty($item['slug'])) {
                continue;
            }
            $scope = (string) ($item['scope'] ?? 'entity');
            $slug = (string) $item['slug'];
            $targetKey = (string) ($item['target_key'] ?? $item['target'] ?? '');
            $def = $this->catalogueService->all()->first(static fn ($d) => ($d['scope'] ?? '') === $scope && ($d['slug'] ?? '') === $slug);
            if (!$def) {
                throw new BlException(__('Directive catalogue introuvable : :scope.:slug', ['scope' => $scope, 'slug' => $slug]));
            }
            $validatedVal = $this->validationService->validateValue((int) $def['id'], $item['value'] ?? null, $entityId);

            $existing = $this->appliedDirectiveService->all()->first(static fn ($d) => ($d['scope'] ?? '') === $scope
                && (int) ($d['gapp_entity_id'] ?? 0) === (int) ($entityId ?? 0)
                && (string) ($d['target_key'] ?? '') === $targetKey
                && (int) ($d['catalogue_directive_id'] ?? 0) === (int) $def['id']);

            $payload = [
                'scope' => $scope,
                'gapp_entity_id' => $scope === 'project' ? null : $entityId,
                'target_key' => $targetKey,
                'catalogue_directive_id' => (int) $def['id'],
                'value' => is_array($validatedVal) ? json_encode($validatedVal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $validatedVal,
            ];

            if ($existing) {
                $this->appliedDirectiveService->update((int) $existing['id'], $payload);
            } else {
                $this->appliedDirectiveService->create($payload);
            }

            $this->pendingService->recordMutation([
                'entity_id' => $scope === 'project' ? null : $entityId,
                'entity_name' => $entity ? (string) $entity['name'] : 'Projet',
                'package_name' => $entity ? (string) ($entity['package_name'] ?? '') : '',
                'scope' => $scope,
                'target_key' => $targetKey,
                'slug' => $slug,
                'catalogue_directive_id' => (int) $def['id'],
                'had_old_value' => $existing !== null,
                'old_value' => $existing ? ($existing['value'] ?? null) : null,
                'has_new_value' => true,
                'new_value' => $payload['value'],
            ]);
            $appliedCount++;
        }

        foreach ($parsed['directives_patch']['unset'] as $item) {
            if (!is_array($item) || empty($item['slug'])) {
                continue;
            }
            $scope = (string) ($item['scope'] ?? 'entity');
            $slug = (string) $item['slug'];
            $targetKey = (string) ($item['target_key'] ?? $item['target'] ?? '');
            $def = $this->catalogueService->all()->first(static fn ($d) => ($d['scope'] ?? '') === $scope && ($d['slug'] ?? '') === $slug);
            if (!$def) {
                continue;
            }
            $existing = $this->appliedDirectiveService->all()->first(static fn ($d) => ($d['scope'] ?? '') === $scope
                && (int) ($d['gapp_entity_id'] ?? 0) === (int) ($entityId ?? 0)
                && (string) ($d['target_key'] ?? '') === $targetKey
                && (int) ($d['catalogue_directive_id'] ?? 0) === (int) $def['id']);

            if ($existing) {
                $this->appliedDirectiveService->destroy((int) $existing['id']);
                $this->pendingService->recordMutation([
                    'entity_id' => $scope === 'project' ? null : $entityId,
                    'entity_name' => $entity ? (string) $entity['name'] : 'Projet',
                    'package_name' => $entity ? (string) ($entity['package_name'] ?? '') : '',
                    'scope' => $scope,
                    'target_key' => $targetKey,
                    'slug' => $slug,
                    'catalogue_directive_id' => (int) $def['id'],
                    'had_old_value' => true,
                    'old_value' => $existing['value'] ?? null,
                    'has_new_value' => false,
                    'new_value' => null,
                ]);
                $removedCount++;
            }
        }

        $ficheService->update($ficheId, [
            'statut' => 'appliquee',
            'applied_at' => now()->format('Y-m-d H:i:s'),
        ]);

        return [
            'applied_count' => $appliedCount,
            'removed_count' => $removedCount,
            'pending_changes' => $this->pendingService->getSummary(),
        ];
    }
}
