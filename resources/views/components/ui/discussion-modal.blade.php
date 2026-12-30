@props([
    'id' => 'gapp-discussions-modal',
    'name' => 'gapp-discussions',
    'channel' => 'global',
    'title' => null,
    'defaultType' => null,
    'size' => 'xl',
])

@php
    $resolvedTitle = $title ?? __('Discussions');
    $modalConfig = [
        'modalName' => $name,
        'channel' => $channel,
        'baseTitle' => $resolvedTitle,
        'defaultType' => $defaultType,
    ];
@endphp

@once
<script>
window.activeUiDiscussionModal = function (cfg = {}) {
    return {
        modalName: cfg.modalName || 'gapp-discussions',
        channel: cfg.channel || 'global',
        baseTitle: cfg.baseTitle || '{{ __("Discussions") }}',
        defaultType: cfg.defaultType || null,

        handleOpen(event) {
            const detail = event?.detail || {};
            const targetChannel = detail.channel || 'global';
            if (this.channel !== targetChannel) {
                return;
            }

            const discussableType = detail.discussable_type || detail.context_type || this.defaultType;
            const discussableId = Number(detail.discussable_id || detail.context_id || 0);
            if (!discussableType || !discussableId) {
                return;
            }

            const contextType = detail.context_type || discussableType;
            const contextId = Number(detail.context_id || discussableId);
            const recordTitle = detail.title ? String(detail.title).trim() : '';
            const modalTitle = recordTitle ? `${this.baseTitle} : ${recordTitle}` : this.baseTitle;
            const subtitle = detail.subtitle ? String(detail.subtitle).trim() : '';

            const store = window.Alpine?.store?.('activeUi');
            store?.setModalMeta?.(this.modalName, {
                title: modalTitle,
                subtitle,
            });
            store?.openModal?.(this.modalName);

            this.$nextTick(() => {
                const panelRoot = this.$refs.panelContainer?.querySelector('[data-aui-discussion-panel]');
                if (panelRoot) {
                    panelRoot.dispatchEvent(new CustomEvent('discussion-panel-load', {
                        bubbles: false,
                        detail: {
                            context_type: contextType,
                            context_id: contextId,
                            discussable_type: discussableType,
                            discussable_id: discussableId,
                            aspect: detail.aspect || null,
                            open_create: Boolean(detail.open_create),
                        },
                    }));
                }
            });
        },
    };
};
</script>
@endonce

<x-ui.modal
    :id="$id"
    :name="$name"
    :title="$resolvedTitle"
    :size="$size"
    :flush="true"
>
    <div x-data="activeUiDiscussionModal(@js($modalConfig))"
         @gapp:open-discussions.window="handleOpen($event)"
         class="flex min-h-0 flex-1 flex-col overflow-hidden p-4"
         :style="fullscreen ? '' : 'height: 72vh; max-height: 72vh;'">
        <div x-ref="panelContainer" class="flex min-h-0 flex-1 flex-col overflow-hidden">
            <x-ui.discussion-panel height-class="h-full min-h-0 flex-1" />
        </div>
    </div>
</x-ui.modal>
