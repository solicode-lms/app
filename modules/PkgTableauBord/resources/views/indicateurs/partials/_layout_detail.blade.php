@extends(request()->boolean('modal') ? 'layouts.modal-fragment' : 'layouts.admin-tw')

@section('title', ($codeIndicateur ?? 'Indicateur') . ' — ' . ($pageTitle ?? 'Détail Indicateur'))

@section('content')
@php
    $etatDonnee = $detail['etat_donnee'] ?? 'DISPONIBLE';
    $isModal = request()->boolean('modal');
@endphp

<div class="{{ $isModal ? 'space-y-3' : 'space-y-4' }}"
     x-data="{
        inModal: {{ $isModal ? 'true' : 'false' }},
        isAnonymized: {{ !empty($isAnonymized) ? 'true' : 'false' }},
        togglingAnonymization: false,
        init() {
            if (this.inModal && this.$store?.activeUi) {
                this.$store.activeUi.setModalMeta('widget-detail-modal', {
                    title: @js($pageTitle ?? __('Détail de l\'indicateur')),
                    subtitle: @js($pageSubtitle ?? ''),
                });
            }
        },
        async toggleAnonymization() {
            if (this.togglingAnonymization) return;
            this.togglingAnonymization = true;
            const nextEnabled = !this.isAnonymized;
            try {
                const res = await window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.toggleAnonymization') }}', { enabled: nextEnabled });
                const resolved = Boolean(res?.isAnonymized ?? nextEnabled);
                this.isAnonymized = resolved;
                if (typeof window.GappUI?.Notifier?.success === 'function' && res?.message) {
                    window.GappUI.Notifier.success(res.message);
                }
                window.dispatchEvent(new CustomEvent('gapp-anonymization-toggled', { detail: { isAnonymized: resolved } }));
                if (this.inModal) {
                    window.dispatchEvent(new CustomEvent('gapp-widget-detail-navigate', { detail: {} }));
                } else {
                    window.location.reload();
                }
            } catch (e) {
                window.GappUI?.Notifier?.error?.(e?.message || 'Erreur lors du changement de mode');
            } finally {
                this.togglingAnonymization = false;
            }
        }
     }">
    @if(!$isModal)
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="flex flex-wrap items-center gap-2 text-lg font-semibold" style="color: var(--aui-text);">
                    @if(empty($hideCodeBadge))
                        <span class="aui-badge aui-badge-brand">{{ $codeIndicateur ?? 'IND' }}</span>
                    @endif
                    <span>{{ $pageTitle ?? 'Détail de l\'indicateur' }}</span>
                </h1>
                @if(!empty($pageSubtitle))
                    <p class="mt-0.5 text-xs" style="color: var(--aui-text-muted);">{{ $pageSubtitle }}</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if(!empty($canToggleAnonymization))
                    <button type="button"
                            @click="toggleAnonymization()"
                            :disabled="togglingAnonymization"
                            class="aui-badge cursor-pointer transition"
                            :class="isAnonymized ? 'aui-badge-warning' : 'aui-badge-neutral'"
                            :title="isAnonymized ? '{{ __('Anonymisation active : cliquer pour afficher les identités') }}' : '{{ __('Anonymisation désactivée : cliquer pour masquer les identités') }}'">
                        <i class="fas mr-1" :class="isAnonymized ? 'fa-user-secret' : 'fa-eye'"></i>
                        <span x-text="isAnonymized ? '{{ __('Mode Chercheur Anonymisé : Activé') }}' : '{{ __('Mode Chercheur Anonymisé : Désactivé') }}'">{{ !empty($isAnonymized) ? __('Mode Chercheur Anonymisé : Activé') : __('Mode Chercheur Anonymisé : Désactivé') }}</span>
                    </button>
                @elseif(!empty($isAnonymized))
                    <span class="aui-badge aui-badge-warning">
                        <i class="fas fa-user-secret mr-1"></i>{{ __('Mode Chercheur Anonymisé') }}
                    </span>
                @endif
                <a href="{{ $dashboardUrl ?? route('widgetUtilisateurs.index') }}" class="aui-btn aui-btn-secondary aui-btn-sm">
                    <i class="fas fa-arrow-left"></i>
                    <span>{{ __('Retour Tableau de Bord') }}</span>
                </a>
                <button type="button" onclick="window.print()" class="aui-btn aui-btn-soft aui-btn-sm hidden md:inline-flex" title="{{ __('Imprimer') }}">
                    <i class="fas fa-print"></i>
                </button>
            </div>
        </div>
    @endif

    @include('PkgTableauBord::indicateurs.partials._filter_bar_v3', ['isModal' => $isModal])

    @if($etatDonnee !== 'DISPONIBLE')
        <x-ui.alert :tone="$etatDonnee === 'NON_CALCULABLE' ? 'warning' : 'info'">
            <div class="font-semibold">
                <i class="fas fa-info-circle mr-1.5"></i>
                {{ $etatDonnee === 'NON_CALCULABLE' ? __('Indicateur non calculable') : __('Aucun enregistrement disponible') }}
            </div>
            <p class="mt-1 text-xs opacity-90">
                {{ $detail['message_etat'] ?? __('Aucune donnée réelle disponible sur le périmètre sélectionné.') }}
            </p>
        </x-ui.alert>
    @else
        @yield('indicateur-content')
    @endif
</div>
@endsection
