<?php

namespace Modules\Core\Models;

use ArrayAccess;
use JsonSerializable;

/**
 * Enregistrement léger en mémoire pour les projections Gapp en lecture seule
 * alimentées par `PkgStatistiques` (`storage_driver: stat` / `StatBase3Service`).
 * Compatible avec `CrudController`, `GenericPolicy` et les vues ActiveUI.
 */
class StatRecord implements ArrayAccess, JsonSerializable
{
    /** @var array<string, mixed> */
    protected array $attributes = [];

    protected string $tableName;
    protected string $labelAttribute;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        array $attributes = [],
        string $tableName = 'stat_records',
        string $labelAttribute = 'id'
    ) {
        $this->attributes = $attributes;
        $this->tableName = $tableName;
        $this->labelAttribute = $labelAttribute;
    }

    public function getKey(): int|string|null
    {
        return $this->attributes['id'] ?? null;
    }

    public function getTable(): string
    {
        return $this->tableName;
    }

    public function entityType(): ?string
    {
        return isset($this->attributes['entity_type']) ? (string) $this->attributes['entity_type'] : null;
    }

    public function entityId(): int|string|null
    {
        return $this->attributes['entity_id'] ?? $this->getKey();
    }

    public function priorityScore(): int
    {
        return (int) ($this->attributes['priority_score'] ?? 0);
    }

    public function tone(): string
    {
        return (string) ($this->attributes['tone'] ?? 'neutral');
    }

    public function isUrgent(): bool
    {
        return !empty($this->attributes['is_urgent']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->attributes;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function getAttribute(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    public function setAttribute(string $name, mixed $value): static
    {
        $this->attributes[$name] = $value;

        return $this;
    }

    public function __get(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    public function __set(string $name, mixed $value): void
    {
        $this->attributes[$name] = $value;
    }

    public function __isset(string $name): bool
    {
        return array_key_exists($name, $this->attributes);
    }

    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists((string) $offset, $this->attributes);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->attributes[(string) $offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->attributes[(string) $offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->attributes[(string) $offset]);
    }

    public function __toString(): string
    {
        $val = $this->attributes[$this->labelAttribute]
            ?? $this->attributes['nom']
            ?? $this->attributes['titre']
            ?? $this->attributes['label']
            ?? $this->attributes['apprenant_nom']
            ?? $this->getKey();

        return (string) ($val ?? '');
    }
}
