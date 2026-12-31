@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $sessions = $payload['sessions'] ?? [];
    $totalSessions = count($sessions);
    $widgetId = $widget->id ?? null;
    $widgetRef = $widget->reference ?? 'LiveCodingTutorielWidget';
    $initialColSpan = (int) ($widgetUtilisateur?->getParametre('col_span', 1) ?? 1);
    $initialCollapsed = (bool) ($widgetUtilisateur?->getParametre('is_collapsed', false) ?? false);
    $savedDisplayMode = $widgetUtilisateur?->getParametre('display_mode', null);
    $initialDisplayMode = in_array($savedDisplayMode, ['title', 'indicators', 'actions', 'full'], true)
        ? $savedDisplayMode
        : ($initialCollapsed ? 'title' : 'full');
    $isPreview = !empty($isPreviewMode);
    $expandSaveUrl = (!$isPreview && $widgetId && \Illuminate\Support\Facades\Route::has('widgetUtilisateurs.savePreference'))
        ? route('widgetUtilisateurs.savePreference')
        : '';

    $resolvedColorSlug = $colorSlug ?? \Modules\PkgWidgets\Widgets\AbstractWidget::resolveSysColorSlug($widget->sysColor?->reference ?? ($bgColor ?? null), 'purple');
    $resolvedIcon = str_contains((string) $icon, 'fa-') && !str_contains((string) $icon, 'fas ') && !str_contains((string) $icon, 'far ')
        ? 'fas ' . $icon
        : $icon;
@endphp

<div class="aui-widget-card"
     data-syscolor="{{ $resolvedColorSlug }}"
     data-display-mode="{{ $initialDisplayMode }}"
     data-expand-widget-id="{{ $widgetId ?? '' }}"
     data-expand-save-url="{{ $expandSaveUrl }}"
     x-data="{
         showHelp: false,
         colSpan: {{ $initialColSpan === 2 ? 2 : 1 }},
         isCollapsed: {{ $initialDisplayMode === 'title' ? 'true' : 'false' }},
         displayMode: @js($initialDisplayMode),
         lastOpenMode: @js($initialDisplayMode !== 'title' ? $initialDisplayMode : 'full'),
         get showActions() { return this.displayMode === 'full' || this.displayMode === 'actions'; },
         actingId: null,
         runPostAction(url, body = {}) {
             if (!url || this.actingId) return;
             this.actingId = url;
             fetch(url, {
                 method: 'POST',
                 credentials: 'same-origin',
                 headers: {
                     'Accept': 'application/json',
                     'Content-Type': 'application/json',
                     'X-Requested-With': 'XMLHttpRequest',
                     'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                 },
                 body: JSON.stringify(body)
             })
             .then(async (r) => { const d = await r.json().catch(() => ({})); if (!r.ok) throw new Error(d.message || 'Erreur'); return d; })
             .then((d) => {
                 if (window.GappUI?.Notifier && d.message) window.GappUI.Notifier.success(d.message);
                 window.dispatchEvent(new CustomEvent('gapp:saved', { detail: { entity: 'widgetUtilisateur', channel: 'widgetUtilisateur' } }));
                 window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
             })
             .catch((e) => {
                 if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Erreur');
             })
             .finally(() => { this.actingId = null; });
         }
     }">

    <div class="aui-widget-header">
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <span class="aui-widget-icon-pill shrink-0">
                <i class="{{ $resolvedIcon }}"></i>
            </span>
            <div class="min-w-0 flex-1">
                <h3 class="whitespace-normal break-words text-sm font-semibold leading-snug" style="color: var(--aui-text);">
                    {{ $title }}
                    @include('PkgWidgets::widget.types._header_slug_badge')
                </h3>
                @if(!empty($subtitle))
                    <p class="whitespace-normal break-words text-[11px] leading-snug" style="color: var(--aui-text-muted);">{{ $subtitle }}</p>
                @endif
            </div>
        </div>
        <div class="flex shrink-0 items-center gap-1 pr-7">
            @if($canRenderData && $totalSessions > 0)
                <span class="aui-badge aui-badge-brand aui-tabular text-[11px]">{{ $totalSessions }}</span>
            @endif
            @include('PkgWidgets::widget.types._data_literacy_header')
            @include('PkgWidgets::widget.types._display_mode_controls')
        </div>
    </div>

    @include('PkgWidgets::widget.types._literacy_box')

    @if($currentResult && !$canRenderData)
        @include('PkgWidgets::widget.types._etat_notice', ['result' => $currentResult])
    @else
        <div class="space-y-3 p-3.5" x-show="showActions">
            @foreach($sessions as $session)
                @php
                    $isRunning = !empty($session['is_running']);
                    $selectedCode = $session['selected_statut_code'] ?? null;
                @endphp
                <div class="space-y-2.5 rounded-xl border p-3"
                     style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                    {{-- Tâche + Projet + Avancement --}}
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold" style="color: var(--aui-text);">
                                <span class="aui-parcours-badge-n1">LC</span>
                                <span>{{ $session['tache_titre'] }}</span>
                                @if(!empty($session['tuto_url']))
                                    <a href="{{ $session['tuto_url'] }}" target="_blank" rel="noopener" class="aui-syscolor-badge" data-syscolor="info">
                                        <i class="fas fa-book-open"></i>{{ __('Tuto') }}
                                    </a>
                                @endif
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]" style="color: var(--aui-text-muted);">
                                <span><i class="fas fa-folder-open mr-1"></i>{{ $session['projet_titre'] }}</span>
                                @if(!empty($session['groupe_nom']) && $session['groupe_nom'] !== '-')
                                    <span class="aui-badge aui-badge-neutral px-1.5 py-0 text-[10px]">{{ $session['groupe_nom'] }}</span>
                                @endif
                            </div>
                        </div>

                        <span class="aui-badge {{ $session['seuil_atteint'] ? 'aui-badge-success' : 'aui-badge-neutral' }} aui-tabular text-[11px]">
                            {{ $session['progression'] }}% / {{ $session['seuil'] }}%
                        </span>
                    </div>

                    {{-- Présentateur Live Coding --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2"
                         style="background-color: var(--aui-surface); border-color: var(--aui-border);">
                        <div class="flex items-center gap-2 text-xs">
                            <span class="aui-badge aui-badge-brand">
                                <i class="fas fa-chalkboard-teacher mr-1"></i>{{ __('Présentateur') }}
                            </span>
                            <strong style="color: var(--aui-text);">
                                {{ $session['selected_apprenant_nom'] ?: __('En attente de sélection') }}
                            </strong>
                            @if(!empty($session['is_self_presenter']))
                                <span class="aui-badge aui-badge-success text-[10px]">{{ __('Vous présentez !') }}</span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            @if($selectedCode === 'IN_LIVE_CODING')
                                <span class="aui-syscolor-badge" data-syscolor="success">
                                    <i class="fas fa-video"></i>{{ __('En Live Coding') }}
                                </span>
                            @elseif($selectedCode === 'READY_FOR_LIVE_CODING')
                                <span class="aui-syscolor-badge" data-syscolor="warning">
                                    <i class="fas fa-hourglass-half"></i>{{ __('Prêt (en attente de démarrage)') }}
                                </span>
                            @elseif($selectedCode === 'A_VALIDER_LIVE_CODING')
                                <span class="aui-syscolor-badge" data-syscolor="info">
                                    <i class="fas fa-clipboard-check"></i>{{ __('En validation Live coding') }}
                                </span>
                            @endif

                            @if(empty($isPreviewMode))
                                @if(!empty($session['commencer_url']))
                                    <button type="button"
                                            class="aui-btn aui-btn-primary aui-btn-xs"
                                            :disabled="actingId !== null"
                                            @click="runPostAction(@js($session['commencer_url']), { etat_code: 'IN_LIVE_CODING' })">
                                        <i class="fas fa-play"></i>{{ __('Commencer') }}
                                    </button>
                                @elseif(!empty($session['terminer_url']))
                                    <button type="button"
                                            class="aui-btn aui-btn-success-soft aui-btn-xs"
                                            :disabled="actingId !== null"
                                            @click="runPostAction(@js($session['terminer_url']), { etat_code: 'A_VALIDER_LIVE_CODING' })">
                                        <i class="fas fa-check"></i>{{ __('Terminé') }}
                                    </button>
                                @endif

                                @if($isRunning && !empty($session['valider_url']))
                                    <button type="button"
                                            class="aui-btn aui-btn-success-soft aui-btn-xs"
                                            :disabled="actingId !== null"
                                            @click="runPostAction(@js($session['valider_url']))">
                                        <i class="fas fa-check-double"></i>{{ __('Valider Live Coding') }}
                                    </button>
                                @elseif(!$isRunning && !empty($session['lancer_url']))
                                    <button type="button"
                                            class="aui-btn aui-btn-primary aui-btn-xs"
                                            :disabled="actingId !== null"
                                            @click="runPostAction(@js($session['lancer_url']), { lancer_maintenant: true })">
                                        <i class="fas fa-play"></i>{{ __('Lancer Live Coding') }}
                                    </button>
                                @endif
                            @endif
                        </div>
                    </div>

                    {{-- Liste des apprenants qui suivent le Live Coding --}}
                    <div class="rounded-lg border px-3 py-2"
                         style="background-color: var(--aui-surface); border-color: var(--aui-border);">
                        <div class="mb-1.5 flex items-center justify-between text-[11px] font-semibold" style="color: var(--aui-text-secondary);">
                            <span>
                                <i class="fas fa-users mr-1" style="color: var(--aui-brand);"></i>
                                {{ __('Apprenants qui suivent le Live Coding') }}
                            </span>
                            <span class="aui-badge aui-badge-neutral aui-tabular text-[10px]">{{ $session['followers_count'] }}</span>
                        </div>
                        @if(empty($session['followers']))
                            <p class="text-[11px] italic" style="color: var(--aui-text-muted);">{{ __('Aucun apprenant suiveur recensé.') }}</p>
                        @else
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($session['followers'] as $follower)
                                    <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px]"
                                          style="{{ !empty($follower['is_self'])
                                              ? 'background-color: var(--aui-brand-soft); border-color: var(--aui-brand); color: var(--aui-brand-soft-text); font-weight: 600;'
                                              : 'background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text);' }}">
                                        <span>{{ $follower['apprenant_nom'] }}</span>
                                        <span class="opacity-65">· {{ $follower['etat_nom'] }}</span>
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
