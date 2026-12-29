<?php

namespace Modules\PkgNotification\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgNotification\Controllers\Base\BaseNotificationController;
use Modules\PkgNotification\Services\NotificationService;

class NotificationController extends BaseNotificationController
{
    /**
     * @DynamicPermissionIgnore
     * Marque toutes les notifications de l'utilisateur courant comme lues.
     */
    public function markAllAsRead(Request $request)
    {
        if (!Auth::check()) {
            return JsonResponseHelper::error('Utilisateur non authentifié.', null, 401);
        }

        $userId = (int) Auth::id();
        $this->notificationService->markAllAsReadForUser($userId);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('Toutes les notifications ont été marquées comme lues.'),
                'unread_count' => 0,
            ]);
        }

        return redirect()->route('notifications.index')->with(
            'success',
            'Toutes les notifications ont été marquées comme lues.'
        );
    }

    /**
     * @DynamicPermissionIgnore
     * Marque une notification spécifique de l'utilisateur comme lue.
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return JsonResponseHelper::error('Utilisateur non authentifié.', null, 401);
        }

        $notification = $this->notificationService->find($id);
        if (!$notification) {
            return JsonResponseHelper::error('Notification introuvable.', null, 404);
        }

        if ((int) $notification->user_id !== (int) $user->id && !$user->hasRole('root')) {
            return JsonResponseHelper::error('Accès non autorisé à cette notification.', null, 403);
        }

        $this->notificationService->markAsRead($id);

        return response()->json([
            'success' => true,
            'id' => $id,
            'unread_count' => $this->notificationService->countUnreadNotifications((int) $user->id),
        ]);
    }

    /**
     * @DynamicPermissionIgnore
     * Met à jour le mode sonore personnel (`all`, `priority_only`, `muted`) sauf si verrouillé par le formateur.
     */
    public function updateSoundPreference(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return JsonResponseHelper::error('Utilisateur non authentifié.', null, 401);
        }

        $validated = $request->validate([
            'sound_mode' => 'required|string|in:' . implode(',', NotificationService::VALID_SOUND_MODES),
        ]);

        $currentState = $this->notificationService->resolveSoundStateForUser($user);
        if (!empty($currentState['muted_by_trainer'])) {
            return response()->json([
                'success' => false,
                'message' => __('Le son des notifications est coupé par votre formateur (:name).', [
                    'name' => $currentState['trainer_name'] ?? __('Formateur'),
                ]),
                'sound_state' => $currentState,
            ], 403);
        }

        $savedMode = $this->notificationService->setUserSoundMode($user, (string) $validated['sound_mode']);
        $nextState = $this->notificationService->resolveSoundStateForUser($user);

        $message = match ($savedMode) {
            NotificationService::SOUND_MODE_MUTED => __('Son des notifications coupé.'),
            NotificationService::SOUND_MODE_PRIORITY_ONLY => __('Son limité aux notifications prioritaires.'),
            default => __('Son activé pour toutes les notifications.'),
        };

        return response()->json([
            'success' => true,
            'message' => $message,
            'sound_state' => $nextState,
        ]);
    }

    /**
     * @DynamicPermissionIgnore
     * Récupère les notifications et l'état sonore (JSON pour la topbar ActiveUI ou HTML dropdown).
     */
    public function getUserNotifications(Request $request)
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            if ($request->wantsJson() || $request->ajax() || $request->boolean('json')) {
                return JsonResponseHelper::error('Utilisateur non authentifié.', null, 401);
            }

            return response('<div class="px-3 py-2 text-center text-xs text-gray-500">Non authentifié</div>', 401);
        }

        if ($request->wantsJson() || $request->ajax() || $request->boolean('json')) {
            return response()->json(
                $this->notificationService->getTopbarFeedForUser($user, 8)
            );
        }

        $userId = (int) $user->id;
        $notifications = $this->notificationService->getUnreadNotifications($userId, 5);
        $unreadNotificationCount = $this->notificationService->countUnreadNotifications($userId);
        $soundState = $this->notificationService->resolveSoundStateForUser($user);

        return view('PkgNotification::notification._dropdown', compact(
            'notifications',
            'unreadNotificationCount',
            'soundState'
        ))->render();
    }
}
