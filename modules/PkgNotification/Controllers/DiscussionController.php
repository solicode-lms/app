<?php

namespace Modules\PkgNotification\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgNotification\Controllers\Base\BaseDiscussionController;
use Modules\PkgNotification\Models\Discussion;
use Modules\PkgNotification\Models\DiscussionMessage;
use Modules\PkgNotification\Services\DiscussionMessageService;

/**
 * Contrôleur applicatif Discussion — socle générique de communication temps réel.
 *
 * @gapp-version V3
 */
class DiscussionController extends BaseDiscussionController
{
    /**
     * Retourne le workspace Discussions (JSON pour `<x-ui.discussion-panel>` ou vue dédiée / embedded).
     *
     * @DynamicPermissionIgnore
     */
    public function workspace(Request $request)
    {
        $contextType = $request->query('context_type') ?: null;
        $contextId = $request->filled('context_id') ? (int) $request->query('context_id') : null;
        $discussableType = $request->query('discussable_type') ?: null;
        $discussableId = $request->filled('discussable_id') ? (int) $request->query('discussable_id') : null;
        $defaultAspect = $request->query('aspect') ?: null;

        try {
            $payload = $this->discussionService->getWorkspacePayload(
                $contextType ? (string) $contextType : null,
                $contextId,
                $discussableType ? (string) $discussableType : null,
                $discussableId,
                Auth::user()
            );
        } catch (AuthorizationException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'data' => $payload,
            ]);
        }

        return view('PkgNotification::discussion.custom.workspace', [
            'workspacePayload' => $payload,
            'defaultAspect' => $defaultAspect,
            'isEmbedded' => $request->boolean('embedded'),
        ]);
    }

    /**
     * Crée un fil de discussion rattaché à un objet/aspect.
     *
     * @DynamicPermissionIgnore
     */
    public function storeContextual(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'discussable_type' => ['required', 'string', 'max:255'],
            'discussable_id' => ['required', 'integer', 'min:1'],
            'context_type' => ['nullable', 'string', 'max:255'],
            'context_id' => ['nullable', 'integer', 'min:1'],
            'aspect' => ['nullable', 'string', 'max:50'],
            'titre' => ['required', 'string', 'max:255'],
            'statut' => ['nullable', 'string', 'max:40'],
            'premier_message' => ['nullable', 'string', 'max:5000'],
        ]);

        try {
            $thread = $this->discussionService->createContextualDiscussion($validated, Auth::user());

            return response()->json([
                'success' => true,
                'data' => $thread,
                'message' => __('Discussion créée avec succès.'),
            ], 201);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Met à jour le statut d'une discussion.
     *
     * @DynamicPermissionIgnore
     */
    public function updateStatut(Request $request, int $discussion): JsonResponse
    {
        $entity = Discussion::findOrFail($discussion);
        $validated = $request->validate([
            'statut' => ['required', 'string', 'max:40'],
        ]);

        try {
            $updated = $this->discussionService->updateStatut($entity, $validated['statut'], Auth::user());

            return response()->json([
                'success' => true,
                'data' => $updated,
                'message' => __('Statut de la discussion mis à jour.'),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Retourne les messages chronologiques et les utilisateurs en train d'écrire.
     *
     * @DynamicPermissionIgnore
     */
    public function messagesIndex(int $discussion): JsonResponse
    {
        $entity = Discussion::findOrFail($discussion);

        try {
            $msgService = app(DiscussionMessageService::class);
            $user = Auth::user();

            return response()->json([
                'success' => true,
                'data' => $msgService->getMessagesForDiscussion($entity, $user),
                'typing_users' => $msgService->getActiveTypingUsers($entity, $user),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Met à jour l'état « en train d'écrire » d'un participant (TTL 4s).
     *
     * @DynamicPermissionIgnore
     */
    public function messagesTyping(Request $request, int $discussion): JsonResponse
    {
        $entity = Discussion::findOrFail($discussion);
        $validated = $request->validate([
            'typing' => ['required', 'boolean'],
        ]);

        try {
            app(DiscussionMessageService::class)->markTyping($entity, Auth::user(), (bool) $validated['typing']);

            return response()->json(['success' => true]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Ajoute un message dans la discussion.
     *
     * @DynamicPermissionIgnore
     */
    public function messagesStore(Request $request, int $discussion): JsonResponse
    {
        $entity = Discussion::findOrFail($discussion);
        $rawText = (string) ($request->input('contenu', $request->input('commentaire', '')));
        $request->merge(['contenu' => trim($rawText)]);
        $validated = $request->validate([
            'contenu' => ['required', 'string', 'max:5000'],
        ]);

        try {
            $message = app(DiscussionMessageService::class)->createMessage($entity, Auth::user(), $validated['contenu']);

            return response()->json([
                'success' => true,
                'data' => $message,
            ], 201);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Modifie un message (réservé à son auteur, marque `(modifié)`).
     *
     * @DynamicPermissionIgnore
     */
    public function messagesUpdate(Request $request, int $discussion, int $message): JsonResponse
    {
        $entity = Discussion::findOrFail($discussion);
        $msg = DiscussionMessage::findOrFail($message);
        $rawText = (string) ($request->input('contenu', $request->input('commentaire', '')));
        $request->merge(['contenu' => trim($rawText)]);
        $validated = $request->validate([
            'contenu' => ['required', 'string', 'max:5000'],
        ]);

        try {
            $updated = app(DiscussionMessageService::class)->updateMessage($entity, $msg, Auth::user(), $validated['contenu']);

            return response()->json([
                'success' => true,
                'data' => $updated,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Supprime un message (réservé à son auteur).
     *
     * @DynamicPermissionIgnore
     */
    public function messagesDestroy(int $discussion, int $message): JsonResponse
    {
        $entity = Discussion::findOrFail($discussion);
        $msg = DiscussionMessage::findOrFail($message);

        try {
            app(DiscussionMessageService::class)->deleteMessage($entity, $msg, Auth::user());

            return response()->json(['success' => true]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }
}
