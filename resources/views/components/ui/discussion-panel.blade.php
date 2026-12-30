@props([
    'initialPayload' => null,
    'defaultAspect' => null,
    'workspaceUrl' => null,
    'storeUrl' => null,
    'statutUrl' => null,
    'chatUrls' => null,
    'heightClass' => 'h-full min-h-0',
])

@php
    $resolvedWorkspaceUrl = $workspaceUrl ?? route('discussions.workspace');
    $resolvedStoreUrl = $storeUrl ?? route('discussions.storeContextual');
    $resolvedStatutUrl = $statutUrl ?? route('discussions.updateStatut', ['discussion' => ':id']);
    $resolvedChatUrls = $chatUrls ?? [
        'index' => route('discussions.messages.index', ['discussion' => ':id']),
        'store' => route('discussions.messages.store', ['discussion' => ':id']),
        'update' => route('discussions.messages.update', ['discussion' => ':id', 'message' => ':msgId']),
        'destroy' => route('discussions.messages.destroy', ['discussion' => ':id', 'message' => ':msgId']),
        'typing' => route('discussions.messages.typing', ['discussion' => ':id']),
    ];

    $panelConfig = [
        'initialPayload' => $initialPayload,
        'defaultAspect' => $defaultAspect,
        'urls' => [
            'workspace' => $resolvedWorkspaceUrl,
            'store' => $resolvedStoreUrl,
            'statut' => $resolvedStatutUrl,
        ],
    ];
@endphp

@once
<script>
window.activeUiDiscussionPanel = function (cfg = {}) {
    return {
        urls: cfg.urls || {},
        loadingWorkspace: false,
        creating: false,
        savingStatut: false,
        showCreateForm: false,
        searchQuery: '',
        filterAspect: 'all',
        context: { type: null, alias: null, id: null, label: '' },
        defaultTarget: { type: null, alias: null, id: null, label: '' },
        targetOptions: [],
        aspectOptions: [],
        statutOptions: [],
        discussions: [],
        activeDiscussionId: null,
        form: {
            targetKey: '',
            aspect: cfg.defaultAspect || 'general',
            titre: '',
            premier_message: '',
        },

        init() {
            if (cfg.initialPayload) {
                this.applyPayload(cfg.initialPayload, cfg.defaultAspect);
            }
        },

        applyPayload(payload, preferredAspect = null) {
            this.context = payload?.context || { type: null, alias: null, id: null, label: '' };
            this.defaultTarget = payload?.default_target || { type: null, alias: null, id: null, label: '' };
            this.targetOptions = Array.isArray(payload?.target_options) ? payload.target_options : [];
            this.aspectOptions = Array.isArray(payload?.aspect_options) ? [...payload.aspect_options] : [];
            if (preferredAspect && !this.aspectOptions.some((a) => String(a.id) === String(preferredAspect))) {
                this.aspectOptions.push({
                    id: String(preferredAspect),
                    label: String(preferredAspect).replace(/_/g, ' ').replace(/^./, (c) => c.toUpperCase()),
                });
            }
            this.statutOptions = Array.isArray(payload?.statut_options) ? payload.statut_options : [];
            this.discussions = Array.isArray(payload?.discussions) ? payload.discussions : [];

            const defaultOpt = this.targetOptions.find((o) => o.type === this.defaultTarget.type && Number(o.id) === Number(this.defaultTarget.id))
                || this.targetOptions[0];
            const resolvedTargetKey = defaultOpt ? `${defaultOpt.type}::${defaultOpt.id}` : '';
            const resolvedAspect = preferredAspect || (this.aspectOptions[0]?.id || 'general');
            this.form.targetKey = resolvedTargetKey;
            this.form.aspect = resolvedAspect;
            this.filterAspect = 'all';

            this.$nextTick(() => {
                this.form.targetKey = resolvedTargetKey;
                this.form.aspect = resolvedAspect;
            });

            if (this.discussions.length > 0) {
                const matchingPreferred = preferredAspect
                    ? this.discussions.find((d) => String(d.aspect) === String(preferredAspect))
                    : null;
                if (matchingPreferred) {
                    this.activeDiscussionId = Number(matchingPreferred.id);
                    this.showCreateForm = false;
                } else {
                    const exists = this.discussions.some((d) => Number(d.id) === Number(this.activeDiscussionId));
                    if (!exists) {
                        this.activeDiscussionId = Number(this.discussions[0].id);
                    }
                }
            } else {
                this.activeDiscussionId = null;
                this.showCreateForm = true;
            }
        },

        async loadContext(params = {}) {
            if (!this.urls.workspace || !window.GappUI?.HttpClient) return;
            this.loadingWorkspace = true;
            try {
                const query = new URLSearchParams();
                if (params.context_type) query.set('context_type', String(params.context_type));
                if (params.context_id) query.set('context_id', String(params.context_id));
                if (params.discussable_type) query.set('discussable_type', String(params.discussable_type));
                if (params.discussable_id) query.set('discussable_id', String(params.discussable_id));
                const url = this.urls.workspace + (query.toString() ? ('?' + query.toString()) : '');
                const res = await window.GappUI.HttpClient.get(url);
                this.applyPayload(res?.data || {}, params.aspect || null);
                if (params.open_create) {
                    this.showCreateForm = true;
                }
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || '{{ __("Impossible de charger les discussions.") }}');
            } finally {
                this.loadingWorkspace = false;
            }
        },

        get filteredDiscussions() {
            const q = (this.searchQuery || '').trim().toLowerCase();
            return (this.discussions || []).filter((d) => {
                if (this.filterAspect !== 'all' && String(d.aspect) !== String(this.filterAspect)) {
                    return false;
                }
                if (q) {
                    const hay = `${d.titre || ''} ${d.target_label || ''} ${d.aspect_label || ''} ${d.author_name || ''}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                return true;
            });
        },

        get activeDiscussion() {
            return (this.discussions || []).find((d) => Number(d.id) === Number(this.activeDiscussionId)) || null;
        },

        selectDiscussion(id) {
            this.activeDiscussionId = Number(id);
        },

        async createDiscussion() {
            const titre = String(this.form.titre || '').trim();
            if (!titre || this.creating) return;

            let discussableType = this.defaultTarget?.type || this.context?.type || '';
            let discussableId = Number(this.defaultTarget?.id || this.context?.id || 0);

            if (this.form.targetKey && this.form.targetKey.includes('::')) {
                const [t, i] = this.form.targetKey.split('::');
                discussableType = t;
                discussableId = Number(i);
            }

            if (!discussableType || !discussableId) {
                window.GappUI?.Notifier?.error('{{ __("Veuillez sélectionner un objet cible.") }}');
                return;
            }

            this.creating = true;
            try {
                const res = await window.GappUI.HttpClient.post(this.urls.store, {
                    discussable_type: discussableType,
                    discussable_id: discussableId,
                    context_type: this.context?.type || null,
                    context_id: this.context?.id || null,
                    aspect: this.form.aspect || 'general',
                    titre: titre,
                    premier_message: String(this.form.premier_message || '').trim() || null,
                });

                if (res?.data) {
                    this.discussions.unshift(res.data);
                    this.activeDiscussionId = Number(res.data.id);
                }
                this.form.titre = '';
                this.form.premier_message = '';
                this.showCreateForm = false;
                window.GappUI?.Notifier?.success(res?.message || '{{ __("Discussion créée.") }}');
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || '{{ __("Impossible de créer la discussion.") }}');
            } finally {
                this.creating = false;
            }
        },

        async changeStatut(nextStatut) {
            const current = this.activeDiscussion;
            if (!current || !current.can_change_statut || this.savingStatut) return;

            this.savingStatut = true;
            try {
                const url = this.urls.statut.replace(':id', String(current.id));
                const res = await window.GappUI.HttpClient.patch(url, { statut: nextStatut });
                if (res?.data) {
                    const idx = this.discussions.findIndex((d) => Number(d.id) === Number(current.id));
                    if (idx !== -1) {
                        this.discussions.splice(idx, 1, res.data);
                    }
                }
                window.GappUI?.Notifier?.success(res?.message || '{{ __("Statut mis à jour.") }}');
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || '{{ __("Impossible de modifier le statut.") }}');
            } finally {
                this.savingStatut = false;
            }
        },

        onChatCountChanged(detail) {
            if (!detail?.targetId) return;
            const target = this.discussions.find((d) => Number(d.id) === Number(detail.targetId));
            if (target && typeof detail.count === 'number') {
                target.messages_count = detail.count;
            }
            if (target && detail?.message?.contenu) {
                target.last_preview = String(detail.message.contenu).slice(0, 80);
            }
        }
    };
};
</script>
@endonce

<div {{ $attributes->merge(['class' => "grid min-h-0 grid-cols-1 gap-4 overflow-hidden lg:grid-cols-12 {$heightClass}"]) }}
     data-aui-discussion-panel="true"
     x-data="activeUiDiscussionPanel(@js($panelConfig))"
     @discussion-panel-load.stop="loadContext($event.detail)"
     @chat-message-sent.stop="onChatCountChanged($event.detail)"
     @chat-message-deleted.stop="onChatCountChanged($event.detail)">

    {{-- Colonne gauche : Liste des discussions + Nouveau sujet --}}
    <div class="flex min-h-0 flex-col overflow-hidden rounded-xl border lg:col-span-5"
         style="border-color: var(--aui-border); background-color: var(--aui-surface);">
        <div class="flex items-center justify-between gap-2 border-b px-3.5 py-2.5"
             style="border-color: var(--aui-border);">
            <div class="min-w-0">
                <div class="truncate text-xs font-semibold" style="color: var(--aui-text);">
                    <i class="fas fa-comments mr-1" style="color: var(--aui-brand);"></i>
                    <span x-text="context.label || defaultTarget.label || '{{ __('Discussions') }}'"></span>
                </div>
                <div class="text-[11px]" style="color: var(--aui-text-muted);">
                    <span x-text="discussions.length"></span> {{ __('fil(s) de discussion') }}
                </div>
            </div>
            <button type="button"
                    class="aui-btn aui-btn-primary aui-btn-xs shrink-0"
                    @click="showCreateForm = !showCreateForm">
                <i class="fas" :class="showCreateForm ? 'fa-times' : 'fa-plus'"></i>
                <span x-text="showCreateForm ? '{{ __('Fermer') }}' : '{{ __('Nouvelle') }}'"></span>
            </button>
        </div>

        {{-- Formulaire rapide de création --}}
        <div x-show="showCreateForm" x-cloak class="space-y-2 border-b p-3"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <template x-if="targetOptions.length > 0">
                <div>
                    <label class="mb-1 block text-[11px] font-medium" style="color: var(--aui-text-muted);">{{ __('Objet ciblé (Session / UA / Tutoriel)') }}</label>
                    <select class="aui-select aui-select-sm w-full" x-model="form.targetKey">
                        <template x-for="opt in targetOptions" :key="opt.type + '::' + opt.id">
                            <option :value="opt.type + '::' + opt.id" x-text="opt.label"></option>
                        </template>
                    </select>
                </div>
            </template>

            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[11px] font-medium" style="color: var(--aui-text-muted);">{{ __('Aspect') }}</label>
                    <select class="aui-select aui-select-sm w-full" x-model="form.aspect">
                        <template x-for="asp in aspectOptions" :key="asp.id">
                            <option :value="asp.id" x-text="asp.label"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-medium" style="color: var(--aui-text-muted);">{{ __('Sujet') }}</label>
                    <input type="text"
                           class="aui-input aui-input-sm w-full"
                           x-model="form.titre"
                           placeholder="{{ __('Ex. Prérequis du tutoriel 2...') }}">
                </div>
            </div>

            <div>
                <textarea rows="2"
                          class="aui-textarea w-full text-xs"
                          x-model="form.premier_message"
                          placeholder="{{ __('Premier message (optionnel)...') }}"></textarea>
            </div>

            <div class="flex justify-end gap-1.5">
                <button type="button" class="aui-btn aui-btn-ghost aui-btn-xs" @click="showCreateForm = false">
                    {{ __('Annuler') }}
                </button>
                <button type="button"
                        class="aui-btn aui-btn-primary aui-btn-xs"
                        :disabled="creating || !form.titre.trim()"
                        @click="createDiscussion()">
                    <i class="fas fa-spinner fa-spin" x-show="creating" x-cloak></i>
                    <i class="fas fa-paper-plane" x-show="!creating"></i>
                    <span>{{ __('Ouvrir la discussion') }}</span>
                </button>
            </div>
        </div>

        {{-- Recherche & filtre aspect --}}
        <div class="flex items-center gap-2 border-b px-3 py-2" style="border-color: var(--aui-border);">
            <input type="text"
                   class="aui-input aui-input-sm flex-1"
                   x-model="searchQuery"
                   placeholder="{{ __('Filtrer les discussions...') }}">
            <select class="aui-select aui-select-sm w-auto" x-model="filterAspect">
                <option value="all">{{ __('Tous aspects') }}</option>
                <template x-for="asp in aspectOptions" :key="'flt-' + asp.id">
                    <option :value="asp.id" x-text="asp.label"></option>
                </template>
            </select>
        </div>

        {{-- Liste des fils --}}
        <div class="flex-1 divide-y overflow-y-auto" style="border-color: var(--aui-border);">
            <template x-if="loadingWorkspace">
                <div class="py-8 text-center text-xs" style="color: var(--aui-text-muted);">
                    <i class="fas fa-spinner fa-spin mr-1"></i>{{ __('Chargement...') }}
                </div>
            </template>

            <template x-if="!loadingWorkspace && filteredDiscussions.length === 0">
                <div class="px-4 py-10 text-center text-xs" style="color: var(--aui-text-muted);">
                    <i class="far fa-comment-dots mb-2 block text-lg opacity-60"></i>
                    <span>{{ __('Aucune discussion ouverte sur ce périmètre.') }}</span>
                </div>
            </template>

            <template x-for="thread in filteredDiscussions" :key="thread.id">
                <button type="button"
                        @click="selectDiscussion(thread.id)"
                        class="block w-full px-3.5 py-2.5 text-left transition-colors"
                        :style="Number(activeDiscussionId) === Number(thread.id)
                            ? { backgroundColor: 'var(--aui-brand-soft)' }
                            : { backgroundColor: 'transparent' }">
                    <div class="flex items-start justify-between gap-2">
                        <span class="truncate text-xs font-semibold" style="color: var(--aui-text);" x-text="thread.titre"></span>
                        <span class="aui-badge shrink-0 text-[10px]" :class="thread.statut_badge_class" x-text="thread.statut_label"></span>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]" style="color: var(--aui-text-muted);">
                        <span class="aui-badge aui-badge-neutral text-[10px]" x-text="thread.aspect_label"></span>
                        <template x-if="thread.target_label">
                            <span class="truncate max-w-[200px]" x-text="thread.target_label"></span>
                        </template>
                        <span class="ml-auto aui-tabular">
                            <i class="far fa-comment mr-0.5"></i><span x-text="thread.messages_count"></span>
                        </span>
                    </div>
                    <template x-if="thread.last_preview">
                        <div class="mt-1 truncate text-[11px]" style="color: var(--aui-text-muted);" x-text="thread.last_preview"></div>
                    </template>
                </button>
            </template>
        </div>
    </div>

    {{-- Colonne droite : Fil de discussion WhatsApp temps réel --}}
    <div class="flex min-h-0 flex-col overflow-hidden lg:col-span-7">
        <div class="mb-2 flex shrink-0 flex-wrap items-center justify-between gap-2 rounded-xl border px-3.5 py-2"
             style="border-color: var(--aui-border); background-color: var(--aui-surface);"
             x-show="activeDiscussion"
             x-cloak>
            <div class="min-w-0">
                <div class="truncate text-sm font-semibold" style="color: var(--aui-text);" x-text="activeDiscussion?.titre"></div>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]" style="color: var(--aui-text-muted);">
                    <span class="aui-badge aui-badge-neutral text-[10px]" x-text="activeDiscussion?.aspect_label"></span>
                    <span x-text="activeDiscussion?.target_label"></span>
                    <span>·</span>
                    <span>{{ __('Ouverte par') }} <strong x-text="activeDiscussion?.author_name"></strong></span>
                </div>
            </div>
            <div class="flex items-center gap-1.5">
                <template x-if="activeDiscussion?.can_change_statut">
                    <select class="aui-select aui-select-sm w-auto text-xs"
                            :value="activeDiscussion?.statut"
                            :disabled="savingStatut"
                            @change="changeStatut($event.target.value)">
                        <template x-for="st in statutOptions" :key="st.id">
                            <option :value="st.id" x-text="st.label" :selected="st.id === activeDiscussion?.statut"></option>
                        </template>
                    </select>
                </template>
                <template x-if="!activeDiscussion?.can_change_statut">
                    <span class="aui-badge text-[11px]" :class="activeDiscussion?.statut_badge_class" x-text="activeDiscussion?.statut_label"></span>
                </template>
            </div>
        </div>

        <x-ui.chat-thread
            :title="__('Échanges entre formateurs')"
            :urls="$resolvedChatUrls"
            :options="['payloadField' => 'contenu', 'showRoleBadge' => true]"
            target-expr="activeDiscussionId"
            height-class="min-h-0 flex-1"
            :empty-text="__('Aucun message dans cette discussion. Démarrez l’échange ci-dessous.')"
        />
    </div>
</div>
