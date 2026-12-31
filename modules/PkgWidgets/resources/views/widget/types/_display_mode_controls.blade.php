@php
    $autoWidgetId = $widget->id ?? null;
    $autoInitial = !empty($autoMode);
    $autoSaveUrl = (empty($isPreviewMode) && $autoWidgetId && \Illuminate\Support\Facades\Route::has('widgetUtilisateurs.savePreference'))
        ? route('widgetUtilisateurs.savePreference')
        : '';
@endphp
<div class="inline-flex items-center rounded-md border p-0.5"
     role="group"
     aria-label="{{ __('Zones affichées du widget') }}"
     data-widget-display-mode-controls="1"
     style="background-color: var(--aui-surface); border-color: var(--aui-border);">
    <button type="button"
            class="inline-flex h-6 items-center justify-center rounded px-1.5 text-[11px] transition"
            data-widget-zone-toggle="indicators"
            :style="showIndicators
                ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);'
                : 'color: var(--aui-text-muted); opacity: 0.65;'"
            :aria-pressed="showIndicators ? 'true' : 'false'"
            :title="showIndicators ? '{{ __('Masquer les indicateurs') }}' : '{{ __('Afficher les indicateurs') }}'"
            @click.stop="toggleZone('indicators')">
        <i class="fas fa-chart-bar"></i>
    </button>
    <button type="button"
            class="inline-flex h-6 items-center justify-center rounded px-1.5 text-[11px] transition"
            data-widget-zone-toggle="actions"
            :style="showActions
                ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);'
                : 'color: var(--aui-text-muted); opacity: 0.65;'"
            :aria-pressed="showActions ? 'true' : 'false'"
            :title="showActions ? '{{ __('Masquer les actions') }}' : '{{ __('Afficher les actions') }}'"
            @click.stop="toggleZone('actions')">
        <i class="fas fa-th-list"></i>
    </button>
    @if($autoSaveUrl !== '')
        <button type="button"
                class="inline-flex h-6 items-center justify-center rounded px-1.5 text-[11px] transition"
                data-widget-zone-toggle="auto_mode"
                x-data="{
                    autoMode: {{ $autoInitial ? 'true' : 'false' }},
                    saving: false,
                    toggleAuto() {
                        if (this.saving) return;
                        this.autoMode = !this.autoMode;
                        this.saving = true;
                        fetch(@js($autoSaveUrl), {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                            },
                            body: JSON.stringify({ widget_id: {{ (int) $autoWidgetId }}, parametres: { auto_mode: this.autoMode } })
                        }).then(r => r.json().catch(() => ({}))).then((res) => {
                            if (window.GappUI?.Notifier) {
                                window.GappUI.Notifier.success(this.autoMode
                                    ? '{{ __('Affichage automatique activé (masqué si 0 action).') }}'
                                    : '{{ __('Affichage automatique désactivé.') }}');
                            }
                            window.dispatchEvent(new CustomEvent('gapp-widget-auto-mode-changed', {
                                detail: { widgetId: {{ (int) $autoWidgetId }}, autoMode: this.autoMode }
                            }));
                        }).catch(() => {}).finally(() => { this.saving = false; });
                    }
                }"
                :style="autoMode
                    ? 'background-color: var(--aui-status-success-soft, var(--aui-brand-soft)); color: var(--aui-status-success-text, var(--aui-brand-soft-text));'
                    : 'color: var(--aui-text-muted); opacity: 0.65;'"
                :aria-pressed="autoMode ? 'true' : 'false'"
                :title="autoMode ? '{{ __('Affichage automatique actif (cliquer pour désactiver)') }}' : '{{ __('Affichage automatique : afficher uniquement si actions à faire') }}'"
                @click.stop="toggleAuto()">
            <i class="fas fa-magic"></i>
        </button>
    @endif
</div>
<button type="button"
        class="aui-btn aui-btn-ghost aui-btn-icon-sm"
        data-widget-collapse-toggle="1"
        :title="displayMode === 'title' ? '{{ __('Déplier le widget') }}' : '{{ __('Replier au titre seul') }}'"
        @click.stop="toggleCollapse()">
    <i class="fas text-[11px]" :class="displayMode === 'title' ? 'fa-plus' : 'fa-minus'"></i>
</button>
