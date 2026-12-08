<?php


namespace Modules\Core\Services;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Models\UserModelFilter;
use Modules\Core\Services\Base\BaseUserModelFilterService;

/**
 * Classe UserModelFilterService pour gérer la persistance de l'entité UserModelFilter.
 */
class UserModelFilterService extends BaseUserModelFilterService
{
    /**
     * Normalise un jeu de filtres en ne conservant que les valeurs non vides.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function normalizeFilters(array $filters): array
    {
        $clean = [];
        foreach ($filters as $key => $value) {
            if ($key === '' || $value === null || $value === '') {
                continue;
            }
            if (is_array($value) && empty($value)) {
                continue;
            }
            $clean[(string) $key] = $value;
        }

        return $clean;
    }

    public function storeLastFilter(string $context_key, string $modelName, array $filters): void
    {
        $userId = Auth::id();
        if (!$userId) {
            return;
        }

        $normalized = $this->normalizeFilters($filters);
        if (empty($normalized)) {
            $this->clearLastFilter($context_key, $modelName);
            return;
        }

        UserModelFilter::updateOrCreate(
            [
                'user_id' => $userId,
                'model_name' => $modelName,
                'context_key' => $context_key,
            ],
            [
                'filters' => $normalized,
            ]
        );
    }

    public function getLastSavedFilter(string $context_key, string $modelName): ?array
    {
        $userId = Auth::id();
        if (!$userId) {
            return null;
        }

        $record = UserModelFilter::where('user_id', $userId)
            ->where('model_name', $modelName)
            ->where('context_key', $context_key)
            ->first();

        $filters = is_array($record?->filters) ? $this->normalizeFilters($record->filters) : [];

        return !empty($filters) ? $filters : null;
    }

    public function clearLastFilter(string $context_key, string $modelName): void
    {
        $userId = Auth::id();
        if (!$userId) {
            return;
        }

        UserModelFilter::where('user_id', $userId)
            ->where('model_name', $modelName)
            ->where('context_key', $context_key)
            ->delete();
    }
}
