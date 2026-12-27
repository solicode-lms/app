<?php

namespace Modules\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Événement métier normalisé émis par `Base3Service` / `YamlBase3Service`
 * lorsqu'une entité active `$emitLifecycleEvents = true` (audit, notifications, effets de bord inter-modules).
 */
class EntityLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param 'created'|'updated'|'deleted' $action
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly string $action,
        public readonly string $entityName,
        public readonly ?string $moduleName,
        public readonly mixed $entity,
        public readonly array $payload = [],
    ) {
    }
}
