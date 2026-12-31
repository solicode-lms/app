<?php

namespace Modules\PkgStatistiques\Services\DTO;

use Carbon\Carbon;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;

/**
 * Résultat normalisé d'une métrique retournée par `StatEngine`.
 */
class StatMetricResult
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $key,
        public readonly StatRegimeEnum $regime,
        public readonly array $payload,
        public readonly Carbon $computedAt,
        public readonly bool $fromCache = false,
        public readonly bool $hasActionsToDo = false,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toCacheArray(): array
    {
        return [
            'key' => $this->key,
            'regime' => $this->regime->value,
            'payload' => $this->payload,
            'computed_at' => $this->computedAt->toIso8601String(),
            'has_actions_to_do' => $this->hasActionsToDo,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromCacheArray(array $data): self
    {
        $regime = StatRegimeEnum::tryFrom((string) ($data['regime'] ?? '')) ?? StatRegimeEnum::CACHE_COURT;
        $computedAt = !empty($data['computed_at'])
            ? Carbon::parse((string) $data['computed_at'])
            : Carbon::now();

        return new self(
            key: (string) ($data['key'] ?? ''),
            regime: $regime,
            payload: is_array($data['payload'] ?? null) ? $data['payload'] : [],
            computedAt: $computedAt,
            fromCache: true,
            hasActionsToDo: (bool) ($data['has_actions_to_do'] ?? false),
        );
    }
}
