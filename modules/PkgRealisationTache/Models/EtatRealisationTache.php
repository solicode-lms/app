<?php

namespace Modules\PkgRealisationTache\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\Base\BaseEtatRealisationTache;

class EtatRealisationTache extends BaseEtatRealisationTache
{
    private static ?bool $hasWorkflowCodeColumnCache = null;

    protected $with = [
        'workflowTache',
        'sysColor',
    ];

    protected $casts = [
        'workflow_code' => WorkflowTacheEnum::class,
    ];

    public function getFillable(): array
    {
        return array_values(array_unique(array_merge(parent::getFillable(), ['workflow_code'])));
    }

    public static function hasWorkflowCodeColumn(): bool
    {
        if (self::$hasWorkflowCodeColumnCache === null) {
            self::$hasWorkflowCodeColumnCache = Schema::hasColumn('etat_realisation_taches', 'workflow_code');
        }

        return self::$hasWorkflowCodeColumnCache;
    }

    public static function resetWorkflowCodeColumnCache(): void
    {
        self::$hasWorkflowCodeColumnCache = null;
    }

    public function resolveWorkflowEnum(): ?WorkflowTacheEnum
    {
        $raw = $this->getAttribute('workflow_code');
        if ($raw instanceof WorkflowTacheEnum) {
            return $raw;
        }
        if (is_string($raw) && trim($raw) !== '') {
            return WorkflowTacheEnum::fromCode($raw);
        }

        return WorkflowTacheEnum::fromCode($this->workflowTache?->code);
    }

    public function resolveWorkflowCode(): ?string
    {
        return $this->resolveWorkflowEnum()?->value ?? $this->workflowTache?->code;
    }

    protected static function booted()
    {
        static::addGlobalScope('ordre', function (Builder $builder) {
            $builder->orderBy('ordre', 'asc');
        });

        static::saving(function (self $model): void {
            if (!self::hasWorkflowCodeColumn()) {
                return;
            }

            $rawCode = $model->getAttributes()['workflow_code'] ?? null;
            $enumCode = $rawCode instanceof WorkflowTacheEnum
                ? $rawCode->value
                : WorkflowTacheEnum::fromCode(is_string($rawCode) ? $rawCode : null)?->value;

            $workflowId = $model->getAttribute('workflow_tache_id');

            if ($model->isDirty('workflow_code') && !$model->isDirty('workflow_tache_id') && $enumCode !== null) {
                $matchedId = WorkflowTache::query()->where('code', $enumCode)->value('id');
                if ($matchedId !== null) {
                    $model->setAttribute('workflow_tache_id', (int) $matchedId);
                }
                return;
            }

            if ($model->isDirty('workflow_tache_id') && !$model->isDirty('workflow_code') && !empty($workflowId)) {
                $matchedCode = WorkflowTache::query()->whereKey($workflowId)->value('code');
                if (is_string($matchedCode) && trim($matchedCode) !== '') {
                    $model->setAttribute('workflow_code', trim($matchedCode));
                }
                return;
            }

            if ($enumCode === null && !empty($workflowId)) {
                $matchedCode = WorkflowTache::query()->whereKey($workflowId)->value('code');
                if (is_string($matchedCode) && trim($matchedCode) !== '') {
                    $model->setAttribute('workflow_code', trim($matchedCode));
                }
            } elseif ($enumCode !== null && empty($workflowId)) {
                $matchedId = WorkflowTache::query()->where('code', $enumCode)->value('id');
                if ($matchedId !== null) {
                    $model->setAttribute('workflow_tache_id', (int) $matchedId);
                }
            }
        });
    }
}
