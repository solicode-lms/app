<?php

namespace Modules\PkgNotification\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgNotification\Controllers\Base\BaseNotificationController;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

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
     * Met à jour le mode sonore (`all`, `priority_only`, `muted`) et/ou le volume (`0..100`) sauf si verrouillé par le formateur.
     */
    public function updateSoundPreference(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return JsonResponseHelper::error('Utilisateur non authentifié.', null, 401);
        }

        $validated = $request->validate([
            'sound_mode' => 'sometimes|string|in:' . implode(',', NotificationService::VALID_SOUND_MODES),
            'sound_volume' => 'sometimes|integer|min:0|max:100',
        ]);

        if (!array_key_exists('sound_mode', $validated) && !array_key_exists('sound_volume', $validated)) {
            throw ValidationException::withMessages([
                'sound_mode' => [__('Veuillez préciser un mode sonore ou un niveau de volume.')],
            ]);
        }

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

        $savedMode = null;
        if (array_key_exists('sound_mode', $validated)) {
            $savedMode = $this->notificationService->setUserSoundMode($user, (string) $validated['sound_mode']);
        }

        $savedVolume = null;
        if (array_key_exists('sound_volume', $validated)) {
            $savedVolume = $this->notificationService->setUserSoundVolume($user, (int) $validated['sound_volume']);
        }

        $nextState = $this->notificationService->resolveSoundStateForUser($user);

        if ($savedMode !== null) {
            $message = match ($savedMode) {
                NotificationService::SOUND_MODE_MUTED => __('Son des notifications coupé.'),
                NotificationService::SOUND_MODE_PRIORITY_ONLY => __('Son limité aux notifications prioritaires.'),
                default => __('Son activé pour toutes les notifications.'),
            };
        } else {
            $message = __('Volume des notifications réglé à :volume %.', ['volume' => $savedVolume]);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'sound_state' => $nextState,
        ]);
    }

    /**
     * @DynamicPermissionIgnore
     * Récupère les notifications et l'état sonore (JSON avec court-circuit `v` ou HTML dropdown).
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
            if ($user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'])) {
                try {
                    app(TacheAffectationService::class)->traiterPlanificationEtAlertesLiveCodingFormateur($user);
                } catch (\Throwable) {
                    // Ne jamais bloquer le flux de notifications topbar
                }
            }

            $clientVersion = trim((string) $request->query('v', ''));
            $currentVersion = $this->notificationService->getFeedVersionToken((int) $user->id);
            if ($clientVersion !== '' && hash_equals($currentVersion, $clientVersion)) {
                return response()->json([
                    'changed' => false,
                    'v' => $currentVersion,
                ]);
            }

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
