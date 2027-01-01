@php
    $rtChatService = app(\Modules\PkgRealisationTache\Services\CommentaireRealisationTacheService::class);
    $rtCanSendBulkMessage = $rtChatService->canSendBulkMessage(auth()->user(), true);
    $rtChatOptions = [
        'payloadField' => 'commentaire',
        'canManageRevision' => $rtChatService->canManageChatRevision(auth()->user()),
        'initialAutoRevision' => $rtChatService->getChatAutoRevisionPreference(auth()->user()),
    ];
    $rtChatUrls = [
        'index' => route('realisationTaches.messages.index', ['realisationTache' => ':id']),
        'store' => route('realisationTaches.messages.store', ['realisationTache' => ':id']),
        'update' => route('realisationTaches.messages.update', ['realisationTache' => ':id', 'message' => ':msgId']),
        'destroy' => route('realisationTaches.messages.destroy', ['realisationTache' => ':id', 'message' => ':msgId']),
        'typing' => route('realisationTaches.messages.typing', ['realisationTache' => ':id']),
        'pinFeedback' => route('realisationTaches.messages.pinFeedback', ['realisationTache' => ':id', 'message' => ':msgId']),
        'revisionPreference' => route('realisationTaches.chatRevisionPreference'),
        'passerEnRevision' => route('realisationTaches.messages.passerEnRevision', ['realisationTache' => ':id']),
    ];
@endphp

<div x-show="mode === 'edit'" x-cloak>
    <x-ui.chat-thread
        :title="__('Échanges sur la tâche')"
        :urls="$rtChatUrls"
        :options="$rtChatOptions"
        target-expr="isOpen && mode === 'edit' ? entityId : null"
    >
        <x-slot:composerTop>
            <template x-if="canManageRevision">
                <div class="mb-2 space-y-1.5" data-aui-chat-revision-controls>
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5"
                         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-[11px] font-medium"
                               style="color: var(--aui-text);">
                            <input type="checkbox"
                                   class="aui-switch"
                                   data-aui-chat-revision-switch
                                   :checked="chatAutoRevision"
                                   :disabled="savingRevisionPref"
                                   @change="toggleChatAutoRevision($event.target.checked)">
                            <span>{{ __('Passer en « Révision nécessaire » à l’envoi') }}</span>
                        </label>
                        <template x-if="!canProposeRevision">
                            <span class="text-[10px]" style="color: var(--aui-text-muted);">
                                {{ __('État non éligible / déjà en révision') }}
                            </span>
                        </template>
                    </div>

                    <template x-if="showRevisionProposal && canProposeRevision && !chatAutoRevision">
                        <div data-aui-chat-revision-proposal
                             class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 text-xs"
                             style="border-color: var(--aui-status-amber-border); background-color: var(--aui-status-amber-soft); color: var(--aui-status-amber-text);">
                            <span class="font-medium">
                                <i class="fas fa-redo mr-1"></i>{{ __('Passer cette tâche en « Révision nécessaire » ?') }}
                            </span>
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                        class="aui-btn aui-btn-primary aui-btn-xs"
                                        :disabled="applyingRevision"
                                        @click="applyRevisionFromProposal()">
                                    <i class="fas fa-check" x-show="!applyingRevision"></i>
                                    <i class="fas fa-spinner fa-spin" x-show="applyingRevision" x-cloak></i>
                                    <span>{{ __('Passer en révision') }}</span>
                                </button>
                                <button type="button"
                                        class="aui-btn aui-btn-ghost aui-btn-xs"
                                        @click="showRevisionProposal = false">
                                    {{ __('Ignorer') }}
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </x-slot:composerTop>
    </x-ui.chat-thread>
</div>

@if($rtCanSendBulkMessage)
<div x-show="mode === 'bulk'"
     x-cloak
     data-aui-bulk-chat-panel
     x-data="{ get rt() { return $store.rtModals?.get(channel) || {}; } }">
    <div class="flex h-full min-h-[420px] max-h-[68vh] flex-col overflow-hidden rounded-xl border"
         style="border-color: var(--aui-border); background-color: var(--aui-surface);">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3.5 py-2.5"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <div class="flex items-center gap-2 text-xs font-semibold" style="color: var(--aui-text);">
                <i class="fas fa-comments" style="color: var(--aui-brand);"></i>
                <span>{{ __('Message aux apprenants sélectionnés') }}</span>
            </div>
            <span class="aui-badge aui-badge-brand aui-tabular text-[11px]"
                  x-text="(rt.bulkTaskCount?.() || 0) + ' {{ __('tâche(s)') }} · ' + ((rt.bulkRecipients || []).length) + ' {{ __('apprenant(s)') }}'"></span>
        </div>

        <div class="border-b px-3.5 py-2"
             style="border-color: var(--aui-border); background-color: var(--aui-surface);"
             x-show="(rt.bulkRecipients || []).length > 0">
            <div class="flex flex-wrap items-center gap-1">
                <template x-for="(name, idx) in (rt.bulkRecipients || []).slice(0, 6)" :key="idx">
                    <span class="aui-badge aui-badge-neutral text-[10px]" x-text="name"></span>
                </template>
                <template x-if="(rt.bulkRecipients || []).length > 6">
                    <span class="aui-badge aui-badge-brand text-[10px]"
                          x-text="'+' + ((rt.bulkRecipients || []).length - 6) + ' {{ __('autres') }}'"></span>
                </template>
            </div>
        </div>

        <div class="border-b px-3.5 py-2 text-xs"
             style="background-color: var(--aui-status-warning-soft); border-color: var(--aui-status-warning-border); color: var(--aui-status-warning-text);"
             x-show="rt.canBulkMessageSelection && !rt.canBulkMessageSelection()"
             x-cloak>
            <i class="fas fa-exclamation-triangle mr-1"></i>
            <span>{{ __('Certaines tâches cochées appartiennent à un autre formateur : vous ne pouvez communiquer en masse qu’avec les apprenants de vos propres projets.') }}</span>
        </div>

        <div class="flex-1 space-y-2.5 overflow-y-auto p-3.5" style="background-color: var(--aui-surface-subtle);">
            <template x-if="rt.bulkMessagesLoading">
                <div class="flex h-full min-h-[140px] items-center justify-center gap-2 text-xs"
                     style="color: var(--aui-text-muted);">
                    <i class="fas fa-spinner fa-spin" style="color: var(--aui-brand);"></i>
                    <span>{{ __('Chargement des messages de groupe…') }}</span>
                </div>
            </template>

            <template x-if="!rt.bulkMessagesLoading && (rt.bulkSentMessages || []).length === 0">
                <div class="flex h-full min-h-[160px] flex-col items-center justify-center text-center text-xs"
                     style="color: var(--aui-text-muted);">
                    <i class="far fa-paper-plane mb-2 text-xl opacity-50"></i>
                    <p class="max-w-[260px]">
                        {{ __('Rédigez un message ci-dessous pour l’envoyer dans le fil de discussion de chaque tâche cochée.') }}
                    </p>
                </div>
            </template>

            <template x-for="(sent, idx) in (rt.bulkSentMessages || [])" :key="(sent.message_ids || []).join('-') + '-' + idx">
                <div class="ml-auto max-w-[94%] rounded-xl border px-3 py-2 text-xs shadow-xs"
                     :style="rt.bulkEditingIndex === idx
                         ? { backgroundColor: 'var(--aui-brand-soft)', borderColor: 'var(--aui-brand)', color: 'var(--aui-text)' }
                         : { backgroundColor: 'var(--aui-brand-soft)', borderColor: 'var(--aui-border)', color: 'var(--aui-text)' }">
                    <p class="whitespace-pre-wrap break-words leading-relaxed" x-text="sent.commentaire"></p>
                    <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[10px]" style="color: var(--aui-text-muted);">
                        <span>
                            <i class="fas fa-check-double mr-1" style="color: var(--aui-status-success-text);"></i>
                            <span x-text="sent.summary"></span>
                            <template x-if="sent.is_edited">
                                <span class="ml-1 italic">({{ __('modifié') }})</span>
                            </template>
                        </span>
                        <div class="inline-flex items-center gap-1.5">
                            <span x-text="sent.time_label"></span>
                            <template x-if="Array.isArray(sent.message_ids) && sent.message_ids.length > 0 && rt.canBulkMessageSelection?.()">
                                <span class="inline-flex items-center gap-1">
                                    <button type="button"
                                            class="rounded px-1 py-0.5 transition-colors hover:bg-[var(--aui-surface-hover)]"
                                            style="color: var(--aui-brand);"
                                            data-aui-bulk-chat-edit
                                            :disabled="rt.bulkMessageSending || sent.deleting"
                                            @click="rt.startEditBulkMessage(idx, $refs.bulkChatInput)"
                                            title="{{ __('Modifier ce message sur toutes les tâches') }}">
                                        <i class="fas fa-pen text-[10px]"></i>
                                    </button>
                                    <button type="button"
                                            class="rounded px-1 py-0.5 transition-colors hover:bg-[var(--aui-surface-hover)]"
                                            style="color: var(--aui-status-danger-text);"
                                            data-aui-bulk-chat-delete
                                            :disabled="rt.bulkMessageSending || sent.deleting"
                                            @click="rt.deleteBulkMessage(idx)"
                                            title="{{ __('Supprimer ce message sur toutes les tâches') }}">
                                        <i class="fas fa-spinner fa-spin text-[10px]" x-show="sent.deleting" x-cloak></i>
                                        <i class="fas fa-trash-alt text-[10px]" x-show="!sent.deleting"></i>
                                    </button>
                                </span>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <div class="space-y-2 border-t p-3"
             style="border-color: var(--aui-border); background-color: var(--aui-surface);">
            <div class="rounded-lg border px-2.5 py-1.5 text-xs"
                 style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);"
                 x-show="rt.bulkMessageError"
                 x-cloak
                 x-text="rt.bulkMessageError"></div>

            <div class="flex items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 text-[11px]"
                 style="border-color: var(--aui-brand); background-color: var(--aui-brand-soft); color: var(--aui-text);"
                 x-show="rt.bulkEditingIndex !== null && rt.bulkEditingIndex !== undefined"
                 x-cloak>
                <span class="font-medium">
                    <i class="fas fa-pen mr-1" style="color: var(--aui-brand);"></i>
                    {{ __('Modification du message en masse') }}
                </span>
                <button type="button"
                        class="aui-btn aui-btn-ghost aui-btn-xs"
                        @click="rt.cancelEditBulkMessage()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Annuler') }}</span>
                </button>
            </div>

            <div class="rounded-lg border px-2.5 py-1.5"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
                 x-show="rt.bulkEditingIndex === null || rt.bulkEditingIndex === undefined">
                <label class="inline-flex cursor-pointer items-center gap-2 text-[11px] font-medium"
                       style="color: var(--aui-text);">
                    <input type="checkbox"
                           class="aui-switch"
                           data-aui-bulk-chat-revision-switch
                           x-model="rt.bulkMessageSetRevision"
                           :disabled="rt.bulkMessageSending || (rt.canBulkMessageSelection && !rt.canBulkMessageSelection())">
                    <span>{{ __('Passer les tâches éligibles en « Révision nécessaire »') }}</span>
                </label>
            </div>

            <textarea
                rows="3"
                class="aui-textarea text-xs"
                data-aui-bulk-chat-input
                x-ref="bulkChatInput"
                placeholder="{{ __('Écrire un message pour les apprenants sélectionnés…') }}"
                x-model="rt.bulkMessageDraft"
                :disabled="rt.bulkMessageSending || (rt.canBulkMessageSelection && !rt.canBulkMessageSelection())"
                @keydown.ctrl.enter.prevent="rt.submitBulkMessage()"
                @keydown.meta.enter.prevent="rt.submitBulkMessage()"
                @keydown.escape="if (rt.bulkEditingIndex !== null) rt.cancelEditBulkMessage()"
            ></textarea>

            <div class="flex items-center justify-between gap-2">
                <span class="hidden text-[10px] sm:inline" style="color: var(--aui-text-muted);">
                    <kbd class="rounded border px-1 py-0.5 font-mono text-[9px]" style="border-color: var(--aui-border-strong);">Ctrl</kbd>
                    +
                    <kbd class="rounded border px-1 py-0.5 font-mono text-[9px]" style="border-color: var(--aui-border-strong);">Entrée</kbd>
                </span>
                <button type="button"
                        class="aui-btn aui-btn-primary aui-btn-sm ml-auto"
                        data-aui-bulk-chat-send
                        :disabled="rt.bulkMessageSending || !(rt.bulkMessageDraft || '').trim() || (rt.canBulkMessageSelection && !rt.canBulkMessageSelection())"
                        @click="rt.submitBulkMessage()">
                    <i class="fas fa-spinner fa-spin" x-show="rt.bulkMessageSending" x-cloak></i>
                    <i :class="(rt.bulkEditingIndex !== null && rt.bulkEditingIndex !== undefined) ? 'fas fa-save' : 'fas fa-paper-plane'" x-show="!rt.bulkMessageSending"></i>
                    <span x-text="(rt.bulkEditingIndex !== null && rt.bulkEditingIndex !== undefined) ? '{{ __('Enregistrer la modification') }}' : '{{ __('Envoyer à la sélection') }}'"></span>
                </button>
            </div>
        </div>
    </div>
</div>
@else
<div x-show="mode === 'bulk'" x-cloak>
    <div class="rounded-lg border p-3.5 text-xs"
         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);">
        <i class="fas fa-info-circle mr-1.5" style="color: var(--aui-brand);"></i>
        <span>{{ __('La messagerie groupée depuis l’édition en masse est réservée au formateur du projet.') }}</span>
    </div>
</div>
@endif
