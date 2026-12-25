<?php
namespace Modules\Core\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Services\UserModelFilterService;

class UserModelFilterController extends Controller
{
    public function __construct(protected UserModelFilterService $userModelFilterService) {}

    /**
     * Enregistre (attache) le filtre actif en base pour l'utilisateur connecté.
     *
     * @DynamicPermissionIgnore
     */
    public function pinFilter(Request $request): JsonResponse
    {
        abort_unless(Auth::check(), 403);

        $validated = $request->validate([
            'model_name' => 'required|string|max:100',
            'context_key' => 'required|string|max:120',
            'filters' => 'nullable|array',
        ]);

        $filters = is_array($validated['filters'] ?? null) ? $validated['filters'] : [];
        $this->userModelFilterService->storeLastFilter(
            $validated['context_key'],
            $validated['model_name'],
            $filters
        );

        $saved = $this->userModelFilterService->getLastSavedFilter(
            $validated['context_key'],
            $validated['model_name']
        );

        return response()->json([
            'success' => true,
            'pinned' => !empty($saved),
            'filters' => $saved ?? [],
        ]);
    }

    /**
     * Détache (supprime) le filtre fixé en base pour l'utilisateur connecté.
     *
     * @DynamicPermissionIgnore
     */
    public function unpinFilter(Request $request): JsonResponse
    {
        abort_unless(Auth::check(), 403);

        $validated = $request->validate([
            'model_name' => 'required|string|max:100',
            'context_key' => 'required|string|max:120',
        ]);

        $this->userModelFilterService->clearLastFilter(
            $validated['context_key'],
            $validated['model_name']
        );

        return response()->json([
            'success' => true,
            'pinned' => false,
        ]);
    }
}
