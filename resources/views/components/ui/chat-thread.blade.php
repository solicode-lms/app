@props([
    'title' => null,
    'urls' => [],
    'options' => [],
    'targetExpr' => 'null',
    'heightClass' => 'h-full min-h-[460px] max-h-[68vh]',
    'showHeader' => true,
    'emptyText' => null,
])

@php
    $resolvedTitle = $title ?? __('Discussion');
    $resolvedEmptyText = $emptyText ?? __('Aucun message pour le moment.');
    $resolvedOptions = array_merge([
        'payloadField' => 'contenu',
        'canManageRevision' => false,
        'initialAutoRevision' => false,
        'showRoleBadge' => false,
    ], is_array($options) ? $options : []);
@endphp

@once
<style>
.gapp-typing-dots {
    display: inline-flex;
    align-items: center;
    gap: 3px;
}
.gapp-typing-dots span {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background-color: var(--aui-status-success-text);
    animation: gappTypingBounce 1.2s infinite ease-in-out;
}
.gapp-typing-dots span:nth-child(2) {
    animation-delay: 0.2s;
}
.gapp-typing-dots span:nth-child(3) {
    animation-delay: 0.4s;
}
@keyframes gappTypingBounce {
    0%, 80%, 100% {
        transform: translateY(0);
        opacity: 0.4;
    }
    40% {
        transform: translateY(-4px);
        opacity: 1;
    }
}
</style>
<script>
window.activeUiChatThread = function (urls, options = {}) {
    return {
        urls: urls || {},
        payloadField: options?.payloadField || 'contenu',
        showRoleBadge: Boolean(options?.showRoleBadge),
        canManageRevision: Boolean(options?.canManageRevision),
        chatAutoRevision: Boolean(options?.initialAutoRevision),
        canProposeRevision: false,
        savingRevisionPref: false,
        applyingRevision: false,
        showRevisionProposal: false,
        activeTargetId: null,
        messages: [],
        pinnedFeedback: '',
        _lastMessagesSig: '',
        typingUsers: [],
        draft: '',
        editingId: null,
        loading: false,
        sending: false,
        errorMessage: '',
        _pollTimer: null,
        _pollInFlight: false,
        _typingActive: false,
        _lastTypingSentAt: 0,
        _visibilityHandler: null,

        init() {
            this._visibilityHandler = () => {
                if (document.hidden) {
                    this.stopPolling();
                } else if (this.activeTargetId) {
                    this.fetchMessages(this.activeTargetId, { silent: true });
                    this.startPolling();
                }
            };
            document.addEventListener('visibilitychange', this._visibilityHandler);
        },

        destroy() {
            this.stopPolling();
            if (this._visibilityHandler) {
                document.removeEventListener('visibilitychange', this._visibilityHandler);
                this._visibilityHandler = null;
            }
            if (this._typingActive && this.activeTargetId) {
                this.sendTypingStatus(this.activeTargetId, false);
                this._typingActive = false;
                this._lastTypingSentAt = 0;
            }
        },

        syncTarget(targetId) {
            const nextId = targetId ? Number(targetId) : null;
            if (nextId === this.activeTargetId) return;

            const prevId = this.activeTargetId;
            this.stopPolling();
            if (this._typingActive && prevId) {
                this.sendTypingStatus(prevId, false);
            }

            this.activeTargetId = nextId;
            this.messages = [];
            this.pinnedFeedback = '';
            this._lastMessagesSig = '';
            this.typingUsers = [];
            this.draft = '';
            this.editingId = null;
            this.errorMessage = '';
            this.showRevisionProposal = false;
            this.canProposeRevision = false;
            this._typingActive = false;
            this._lastTypingSentAt = 0;
            this._pollInFlight = false;

            if (nextId) {
                this.fetchMessages(nextId, { silent: false });
                if (!document.hidden) {
                    this.startPolling();
                }
            }
        },

        startPolling() {
            this.stopPolling();
            if (!this.activeTargetId || document.hidden) return;

            this._pollTimer = setInterval(() => {
                if (!this.activeTargetId || document.hidden || this._pollInFlight || this.sending) {
                    return;
                }
                this.fetchMessages(this.activeTargetId, { silent: true });
            }, 1000);
        },

        stopPolling() {
            if (this._pollTimer) {
                clearInterval(this._pollTimer);
                this._pollTimer = null;
            }
        },

        isNearBottom() {
            const container = this.$refs.messagesContainer;
            if (!container) return true;
            return (container.scrollHeight - container.scrollTop - container.clientHeight) <= 60;
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const container = this.$refs.messagesContainer;
                if (container) {
                    container.scrollTop = container.scrollHeight;
                }
            });
        },

        messageText(msg) {
            return String(msg?.contenu ?? msg?.commentaire ?? '');
        },

        async fetchMessages(targetId, opts = {}) {
            const silent = Boolean(opts?.silent);
            if (!targetId || !this.urls.index) return;
            if (silent && (this._pollInFlight || this.sending || document.hidden)) return;

            if (silent) {
                this._pollInFlight = true;
            } else {
                this.loading = true;
                this.errorMessage = '';
            }

            try {
                const wasNearBottom = silent ? this.isNearBottom() : true;
                const res = await window.GappUI.HttpClient.get(this.urls.index.replace(':id', String(targetId)));
                if (this.activeTargetId !== targetId) return;

                const incomingMessages = Array.isArray(res?.data) ? res.data : [];
                const nextSig = JSON.stringify(incomingMessages);
                const messagesChanged = nextSig !== this._lastMessagesSig;
                if (messagesChanged) {
                    this._lastMessagesSig = nextSig;
                    this.messages = incomingMessages;
                }

                const incomingTyping = Array.isArray(res?.typing_users) ? res.typing_users : [];
                const prevTypingCount = this.typingUsers.length;
                if (JSON.stringify(incomingTyping) !== JSON.stringify(this.typingUsers)) {
                    this.typingUsers = incomingTyping;
                }

                const nextPinned = typeof res?.pinned_feedback === 'string' ? res.pinned_feedback : '';
                if (nextPinned !== this.pinnedFeedback) {
                    this.pinnedFeedback = nextPinned;
                }

                if (res?.can_manage_chat_revision !== undefined) {
                    this.canManageRevision = Boolean(res.can_manage_chat_revision);
                }
                if (!silent && res?.chat_auto_revision !== undefined) {
                    this.chatAutoRevision = Boolean(res.chat_auto_revision);
                }
                if (res?.can_propose_revision !== undefined) {
                    this.canProposeRevision = Boolean(res.can_propose_revision);
                    if (!this.canProposeRevision) {
                        this.showRevisionProposal = false;
                    }
                }

                if (!silent || (wasNearBottom && (messagesChanged || (incomingTyping.length > 0 && prevTypingCount === 0)))) {
                    this.scrollToBottom();
                }
            } catch (error) {
                if (this.activeTargetId !== targetId) return;
                if (!silent) {
                    this.errorMessage = error?.message || '{{ __("Impossible de charger les messages.") }}';
                }
            } finally {
                if (silent) {
                    this._pollInFlight = false;
                } else if (this.activeTargetId === targetId) {
                    this.loading = false;
                }
            }
        },

        onDraftInput() {
            if (!this.activeTargetId) return;
            const hasText = (this.draft || '').trim().length > 0;
            if (hasText) {
                const now = Date.now();
                if (!this._typingActive || (now - this._lastTypingSentAt) >= 1500) {
                    this._typingActive = true;
                    this._lastTypingSentAt = now;
                    this.sendTypingStatus(this.activeTargetId, true);
                }
            } else if (this._typingActive) {
                this._typingActive = false;
                this._lastTypingSentAt = 0;
                this.sendTypingStatus(this.activeTargetId, false);
            }
        },

        async sendTypingStatus(targetId, typing) {
            if (!targetId || !this.urls.typing || !window.GappUI?.HttpClient) return;
            try {
                await window.GappUI.HttpClient.post(
                    this.urls.typing.replace(':id', String(targetId)),
                    { typing: Boolean(typing) }
                );
            } catch (_) {
                // Indicateur de saisie best-effort
            }
        },

        typingLabel() {
            const names = (this.typingUsers || []).map((u) => u?.name).filter(Boolean);
            if (names.length === 0) return '';
            if (names.length === 1) {
                return names[0] + ' {{ __("est en train d’écrire...") }}';
            }
            return names.join(', ') + ' {{ __("sont en train d’écrire...") }}';
        },

        startEdit(msg) {
            if (!msg?.can_edit) return;
            this.editingId = msg.id;
            this.draft = this.messageText(msg);
            this.$nextTick(() => {
                this.$refs.chatInput?.focus();
            });
        },

        cancelEdit() {
            this.editingId = null;
            this.draft = '';
            if (this._typingActive && this.activeTargetId) {
                this._typingActive = false;
                this._lastTypingSentAt = 0;
                this.sendTypingStatus(this.activeTargetId, false);
            }
        },

        async sendMessage() {
            const rawDraft = (this.draft && this.draft.length > 0)
                ? this.draft
                : (this.$refs.chatInput?.value ?? '');
            const text = String(rawDraft).trim();
            if (!text || !this.activeTargetId || this.sending) return;

            if (this._typingActive) {
                this._typingActive = false;
                this._lastTypingSentAt = 0;
                this.sendTypingStatus(this.activeTargetId, false);
            }

            this.sending = true;
            try {
                const body = {};
                body[this.payloadField] = text;

                if (this.editingId !== null) {
                    const url = this.urls.update
                        .replace(':id', String(this.activeTargetId))
                        .replace(':msgId', String(this.editingId));
                    const res = await window.GappUI.HttpClient.patch(url, body);
                    const updated = res?.data;
                    if (updated) {
                        const idx = this.messages.findIndex((m) => Number(m.id) === Number(updated.id));
                        if (idx !== -1) {
                            this.messages.splice(idx, 1, updated);
                        }
                    }
                    this._lastMessagesSig = JSON.stringify(this.messages);
                    this.editingId = null;
                    this.draft = '';
                    if (this.$refs.chatInput) {
                        this.$refs.chatInput.value = '';
                    }
                    this.$dispatch('chat-message-updated', { targetId: this.activeTargetId, message: updated });
                } else {
                    if (this.canManageRevision) {
                        body.set_revision_necessaire = Boolean(this.chatAutoRevision);
                    }
                    const url = this.urls.store.replace(':id', String(this.activeTargetId));
                    const res = await window.GappUI.HttpClient.post(url, body);
                    if (res?.data) {
                        this.messages.push(res.data);
                    }
                    this._lastMessagesSig = JSON.stringify(this.messages);
                    this.draft = '';
                    if (this.$refs.chatInput) {
                        this.$refs.chatInput.value = '';
                    }
                    if (res?.can_propose_revision !== undefined) {
                        this.canProposeRevision = Boolean(res.can_propose_revision);
                    }
                    if (res?.revision_applied) {
                        this.showRevisionProposal = false;
                        this.notifyRevisionApplied(res);
                    } else if (this.canManageRevision && this.canProposeRevision && !this.chatAutoRevision) {
                        this.showRevisionProposal = true;
                    }
                    this.$dispatch('chat-message-sent', { targetId: this.activeTargetId, message: res?.data || null, count: this.messages.length });
                    this.scrollToBottom();
                }
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || '{{ __("Impossible d’enregistrer le message.") }}');
            } finally {
                this.sending = false;
            }
        },

        async toggleChatAutoRevision(enabled) {
            if (!this.canManageRevision || !this.urls.revisionPreference || this.savingRevisionPref) {
                return;
            }
            const prev = this.chatAutoRevision;
            this.chatAutoRevision = Boolean(enabled);
            this.savingRevisionPref = true;
            try {
                const res = await window.GappUI.HttpClient.post(this.urls.revisionPreference, {
                    enabled: this.chatAutoRevision,
                });
                if (res?.enabled !== undefined) {
                    this.chatAutoRevision = Boolean(res.enabled);
                }
                if (this.chatAutoRevision) {
                    this.showRevisionProposal = false;
                }
                window.GappUI?.Notifier?.success(
                    res?.message || (this.chatAutoRevision
                        ? '{{ __("Révision automatique activée dans le chat.") }}'
                        : '{{ __("Révision automatique désactivée dans le chat.") }}')
                );
            } catch (error) {
                this.chatAutoRevision = prev;
                window.GappUI?.Notifier?.error(error?.message || '{{ __("Impossible d’enregistrer le paramètre.") }}');
            } finally {
                this.savingRevisionPref = false;
            }
        },

        async applyRevisionFromProposal() {
            if (!this.canManageRevision || !this.activeTargetId || !this.urls.passerEnRevision || this.applyingRevision) {
                return;
            }
            this.applyingRevision = true;
            try {
                const url = this.urls.passerEnRevision.replace(':id', String(this.activeTargetId));
                const res = await window.GappUI.HttpClient.post(url, {});
                this.showRevisionProposal = false;
                if (res?.can_propose_revision !== undefined) {
                    this.canProposeRevision = Boolean(res.can_propose_revision);
                }
                if (res?.changed) {
                    this.notifyRevisionApplied(res);
                } else {
                    window.GappUI?.Notifier?.info(res?.message || '{{ __("La tâche n’a pas été modifiée.") }}');
                }
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || '{{ __("Impossible de passer en révision nécessaire.") }}');
            } finally {
                this.applyingRevision = false;
            }
        },

        notifyRevisionApplied(res) {
            window.GappUI?.Notifier?.success(
                res?.message || '{{ __("Tâche passée en « Révision nécessaire ».") }}'
            );
            window.dispatchEvent(new CustomEvent('realisation-tache:chat-revision-applied', {
                detail: {
                    id: res?.item?.id || this.activeTargetId,
                    item: res?.item || null,
                    etat_realisation_tache_id: res?.etat_realisation_tache_id || null,
                    workflow_code: res?.workflow_code || 'REVISION_NECESSAIRE',
                },
            }));
            window.dispatchEvent(new CustomEvent('gapp:saved', {
                detail: {
                    entity: 'realisationTache',
                    item: res?.item || null,
                    mode: 'edit',
                },
            }));
        },

        async pinFeedback(msg) {
            if (!msg?.can_pin_feedback || !this.activeTargetId || !this.urls.pinFeedback || this.sending) return;

            this.sending = true;
            try {
                const url = this.urls.pinFeedback
                    .replace(':id', String(this.activeTargetId))
                    .replace(':msgId', String(msg.id));
                const res = await window.GappUI.HttpClient.post(url, {});
                if (Array.isArray(res?.data)) {
                    this.messages = res.data;
                    this._lastMessagesSig = JSON.stringify(this.messages);
                }
                this.pinnedFeedback = typeof res?.pinned_feedback === 'string' ? res.pinned_feedback : '';
                window.GappUI?.Notifier?.success(
                    this.pinnedFeedback
                        ? '{{ __("Message fixé comme feedback principal.") }}'
                        : '{{ __("Feedback principal retiré.") }}'
                );
                window.dispatchEvent(new CustomEvent('gapp:saved', {
                    detail: {
                        entity: 'realisationTache',
                        item: res?.item || null,
                        mode: 'edit',
                    },
                }));
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || '{{ __("Impossible de fixer ce feedback.") }}');
            } finally {
                this.sending = false;
            }
        },

        async deleteMessage(msg) {
            if (!msg?.can_delete || !this.activeTargetId || this.sending) return;
            const confirmed = await window.GappUI.Notifier.confirmDelete({
                title: '{{ __("Supprimer le message") }}',
                text: '{{ __("Voulez-vous vraiment supprimer ce message ?") }}',
            });
            if (!confirmed) return;

            this.sending = true;
            try {
                const url = this.urls.destroy
                    .replace(':id', String(this.activeTargetId))
                    .replace(':msgId', String(msg.id));
                await window.GappUI.HttpClient.delete(url);
                this.messages = this.messages.filter((m) => Number(m.id) !== Number(msg.id));
                this._lastMessagesSig = JSON.stringify(this.messages);
                if (Number(this.editingId) === Number(msg.id)) {
                    this.cancelEdit();
                }
                this.$dispatch('chat-message-deleted', { targetId: this.activeTargetId, count: this.messages.length });
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || '{{ __("Impossible de supprimer le message.") }}');
            } finally {
                this.sending = false;
            }
        }
    };
};
</script>
@endonce

<div {{ $attributes->merge(['class' => "flex {$heightClass} flex-col overflow-hidden rounded-xl border"]) }}
     style="border-color: var(--aui-border); background-color: var(--aui-surface);"
     x-data="activeUiChatThread(@js($urls), @js($resolvedOptions))"
     x-effect="syncTarget({{ $targetExpr }})">

    @if($showHeader)
        <div class="flex shrink-0 items-center justify-between gap-2 border-b px-3.5 py-2.5"
             style="border-color: var(--aui-border); background-color: var(--aui-surface);">
            <span class="flex min-w-0 items-center gap-1.5 text-xs font-semibold" style="color: var(--aui-text);">
                <i class="fas fa-comments shrink-0" style="color: var(--aui-status-success-text);"></i>
                <span class="truncate">{{ $resolvedTitle }}</span>
            </span>
            <div class="flex shrink-0 items-center gap-2">
                @isset($headerActions)
                    {{ $headerActions }}
                @endisset
                <span class="aui-badge aui-badge-neutral aui-tabular" x-text="messages.length"></span>
            </div>
        </div>
    @endif

    <template x-if="pinnedFeedback">
        <div class="flex items-start gap-2 border-b px-3.5 py-2 text-xs"
             style="border-color: var(--aui-status-warning-border); background-color: var(--aui-status-warning-bg);">
            <i class="fas fa-thumbtack mt-0.5 shrink-0" style="color: var(--aui-status-warning-text);"></i>
            <div class="min-w-0">
                <span class="block text-[11px] font-semibold" style="color: var(--aui-status-warning-text);">{{ __('Feedback principal formateur') }}</span>
                <span class="break-words" style="color: var(--aui-text);" x-text="pinnedFeedback"></span>
            </div>
        </div>
    </template>

    @isset($beforeMessages)
        {{ $beforeMessages }}
    @endisset

    <div class="min-h-0 flex-1 space-y-2 overflow-y-auto p-3"
         x-ref="messagesContainer"
         style="background-color: var(--aui-surface-subtle); min-height: 120px;">
        <template x-if="loading">
            <div class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">
                <i class="fas fa-spinner fa-spin mr-1"></i>{{ __('Chargement des messages...') }}
            </div>
        </template>

        <template x-if="!loading && errorMessage">
            <div class="rounded-lg border px-3 py-2 text-xs"
                 style="background-color: var(--aui-status-warning-bg); border-color: var(--aui-status-warning-border); color: var(--aui-status-warning-text);"
                 x-text="errorMessage"></div>
        </template>

        <template x-if="!loading && !errorMessage && !activeTargetId">
            <div class="py-10 text-center text-xs" style="color: var(--aui-text-muted);">
                <i class="far fa-comments mb-2 block text-lg opacity-60"></i>
                <span>{{ __('Sélectionnez une discussion pour afficher les échanges.') }}</span>
            </div>
        </template>

        <template x-if="!loading && !errorMessage && activeTargetId && messages.length === 0">
            <div class="py-10 text-center text-xs" style="color: var(--aui-text-muted);">
                <i class="far fa-comments mb-2 block text-lg opacity-60"></i>
                <span>{{ $resolvedEmptyText }}</span>
            </div>
        </template>

        <template x-for="(msg, index) in messages" :key="msg.id">
            <div>
                {{-- Séparateur de date --}}
                <template x-if="index === 0 || messages[index - 1].date_label !== msg.date_label">
                    <div class="my-2 text-center">
                        <span class="aui-badge aui-badge-neutral text-[11px]" x-text="msg.date_label"></span>
                    </div>
                </template>

                {{-- Bulle message --}}
                <div class="mb-2 flex" :class="msg.is_mine ? 'justify-end' : 'justify-start'">
                    <div class="max-w-[85%] rounded-xl border px-3 py-2 text-xs shadow-xs"
                         :style="msg.is_mine
                             ? { backgroundColor: 'var(--aui-brand-soft)', borderColor: 'var(--aui-border-strong)' }
                             : { backgroundColor: 'var(--aui-surface)', borderColor: 'var(--aui-border)' }">
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-semibold"
                                      :style="{ color: msg.sender_role === 'apprenant' ? 'var(--aui-status-success-text)' : 'var(--aui-brand)' }"
                                      x-text="msg.sender_name"></span>
                                <template x-if="showRoleBadge && msg.sender_role_label">
                                    <span class="aui-badge aui-badge-neutral text-[10px]" x-text="msg.sender_role_label"></span>
                                </template>
                            </div>
                            <div class="inline-flex items-center gap-1" x-show="msg.can_pin_feedback || msg.can_edit || msg.can_delete">
                                <template x-if="msg.can_pin_feedback">
                                    <button type="button"
                                            class="rounded p-0.5 transition-opacity hover:opacity-80"
                                            :style="{ color: msg.is_pinned_feedback ? 'var(--aui-status-warning-text)' : 'var(--aui-text-muted)' }"
                                            @click="pinFeedback(msg)"
                                            :title="msg.is_pinned_feedback ? '{{ __('Retirer du feedback principal') }}' : '{{ __('Fixer comme feedback principal') }}'">
                                        <i class="fas fa-thumbtack text-[10px]"></i>
                                    </button>
                                </template>
                                <template x-if="msg.can_edit">
                                    <button type="button"
                                            class="rounded p-0.5 transition-opacity hover:opacity-80"
                                            style="color: var(--aui-text-muted);"
                                            @click="startEdit(msg)"
                                            title="{{ __('Modifier') }}">
                                        <i class="fas fa-pen text-[10px]"></i>
                                    </button>
                                </template>
                                <template x-if="msg.can_delete">
                                    <button type="button"
                                            class="rounded p-0.5 transition-opacity hover:opacity-80"
                                            style="color: var(--aui-status-danger-text);"
                                            @click="deleteMessage(msg)"
                                            title="{{ __('Supprimer') }}">
                                        <i class="fas fa-trash text-[10px]"></i>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <template x-if="msg.is_pinned_feedback">
                            <div class="mb-1">
                                <span class="aui-badge aui-badge-warning text-[10px]">
                                    <i class="fas fa-thumbtack mr-1"></i>{{ __('Feedback principal') }}
                                </span>
                            </div>
                        </template>

                        <div class="whitespace-pre-wrap break-words text-[13px] leading-snug"
                             style="color: var(--aui-text);"
                             x-text="messageText(msg)"></div>

                        <div class="mt-1 text-right text-[10px]" style="color: var(--aui-text-muted);">
                            <span x-text="msg.time_label"></span>
                            <template x-if="msg.is_edited">
                                <span class="ml-1 italic">{{ __('(modifié)') }}</span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <template x-if="!loading && !errorMessage && typingUsers.length > 0">
            <div class="mb-2 flex justify-start">
                <div class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs italic"
                     style="background-color: var(--aui-surface); border-color: var(--aui-border); color: var(--aui-text-muted);">
                    <span class="gapp-typing-dots" aria-hidden="true"><span></span><span></span><span></span></span>
                    <span x-text="typingLabel()"></span>
                </div>
            </div>
        </template>
    </div>

    <div class="shrink-0 border-t p-2.5" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
        @isset($composerTop)
            {{ $composerTop }}
        @endisset

        <template x-if="editingId !== null">
            <div class="mb-2 flex items-center justify-between rounded-lg border px-2.5 py-1 text-xs"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <span class="font-medium" style="color: var(--aui-brand);">
                    <i class="fas fa-pen mr-1"></i>{{ __('Modification du message') }}
                </span>
                <button type="button"
                        class="aui-btn aui-btn-ghost aui-btn-xs"
                        @click="cancelEdit()">
                    {{ __('Annuler') }} (Échap)
                </button>
            </div>
        </template>

        <div class="flex items-end gap-2">
            <textarea
                x-ref="chatInput"
                x-model="draft"
                rows="2"
                class="aui-textarea flex-1 resize-none text-xs"
                placeholder="{{ __('Écrire un message... (Entrée pour envoyer)') }}"
                :disabled="sending || !activeTargetId"
                @input="onDraftInput()"
                @keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); sendMessage(); }"
                @keydown.escape="if (editingId !== null) { $event.preventDefault(); $event.stopPropagation(); cancelEdit(); }"
            ></textarea>
            <button type="button"
                    class="aui-btn aui-btn-success aui-btn-sm shrink-0"
                    :disabled="sending || !activeTargetId || !draft.trim()"
                    @click="sendMessage()"
                    :title="editingId !== null ? '{{ __('Enregistrer') }}' : '{{ __('Envoyer') }}'">
                <i class="fas fa-spinner fa-spin" x-show="sending" x-cloak></i>
                <i :class="editingId !== null ? 'fas fa-check' : 'fas fa-paper-plane'" x-show="!sending"></i>
            </button>
        </div>
    </div>
</div>
