@php
    $apprenantStartup = Auth::user()?->apprenant;
    $presenceServiceStartup = app(\Modules\PkgAbsences\Services\PresenceService::class);
    if ($apprenantStartup) {
        app(\Modules\PkgAbsences\Services\SeanceFormationService::class)
            ->synchroniserSeancesAutomatiques(null, (int) $apprenantStartup->id);
    }
    $pendingPresenceStartup = $apprenantStartup
        ? $presenceServiceStartup->getPresenceAConfirmerPourApprenant((int) $apprenantStartup->id)
        : null;
    $pendingPayloadStartup = $pendingPresenceStartup
        ? $presenceServiceStartup->formatPresencePourModale($pendingPresenceStartup)
        : null;
@endphp

@if($apprenantStartup)
<script>
window.auiPresenceStartupModal = window.auiPresenceStartupModal || function (cfg) {
    return {
        open: Boolean(cfg && cfg.initial && cfg.initial.id),
        presence: (cfg && cfg.initial) ? cfg.initial : {},
        submitting: false,
        error: '',
        _timer: null,
        init() {
            this._timer = window.setInterval(() => {
                if (this.open || !cfg?.checkUrl) return;
                this.verifier();
            }, 120000);
        },
        destroy() {
            if (this._timer) window.clearInterval(this._timer);
        },
        async verifier() {
            try {
                const res = await fetch(cfg.checkUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) return;
                const payload = await res.json();
                if (payload?.has_pending && payload.presence?.id) {
                    this.presence = payload.presence;
                    this.error = '';
                    this.open = true;
                }
            } catch (_) {}
        },
        async confirmer() {
            if (!this.presence?.id || this.submitting) return;
            this.submitting = true;
            this.error = '';
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                const res = await fetch(cfg.confirmUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ presence_id: this.presence.id }),
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok || payload.success === false) {
                    throw new Error(payload.message || 'Erreur lors de la confirmation de présence.');
                }
                this.open = false;
                if (window.Alpine?.store('activeUi')?.notify && payload.message) {
                    window.Alpine.store('activeUi').notify({ type: 'success', message: payload.message });
                }
                window.dispatchEvent(new CustomEvent('pkgabsences:presence-updated'));
            } catch (err) {
                this.error = err.message || 'Erreur lors de la confirmation de présence.';
            } finally {
                this.submitting = false;
            }
        },
    };
};
</script>

<div id="presenceStartupModal"
     x-data="auiPresenceStartupModal({
         initial: @js($pendingPayloadStartup),
         checkUrl: @js(route('presences.checkActive')),
         confirmUrl: @js(route('presences.confirmerMaPresence'))
     })"
     x-show="open"
     x-cloak
     class="fixed inset-0 flex items-center justify-center p-4"
     style="display: none; z-index: calc(var(--aui-z-modal-base, 50) + 40); background-color: var(--aui-backdrop);"
     role="dialog"
     aria-modal="true"
     aria-labelledby="presenceStartupModalLabel">
    <div class="aui-card w-full max-w-md overflow-hidden"
         style="background-color: var(--aui-surface); border-color: var(--aui-border-strong); box-shadow: var(--aui-shadow-lg);">
        <div class="flex items-center justify-between px-4 py-3 border-b"
             style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
            <h3 id="presenceStartupModalLabel" class="text-sm font-semibold flex items-center gap-2">
                <i class="fas fa-user-check"></i>
                <span>{{ __('Confirmation de présence') }}</span>
            </h3>
            <span class="aui-badge aui-badge-info" x-text="presence.code_seance || 'Séance'"></span>
        </div>

        <div class="p-4 space-y-3">
            <p class="text-sm" style="color: var(--aui-text);">
                {{ __('Veuillez confirmer votre présence pour la séance de formation en cours :') }}
            </p>

            <div class="rounded-lg border p-3 space-y-1.5 text-sm"
                 style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                <div class="flex items-center justify-between gap-2">
                    <span style="color: var(--aui-text-muted);">{{ __('Date :') }}</span>
                    <strong id="presence-modal-date" class="aui-tabular" style="color: var(--aui-text);" x-text="presence.date_seance || '—'"></strong>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span style="color: var(--aui-text-muted);">{{ __('Séance :') }}</span>
                    <strong id="presence-modal-seance" style="color: var(--aui-text);" x-text="presence.seance_nom || presence.code_seance || '—'"></strong>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span style="color: var(--aui-text-muted);">{{ __('Groupe :') }}</span>
                    <strong id="presence-modal-groupe" style="color: var(--aui-text);" x-text="presence.groupe_nom || '—'"></strong>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span style="color: var(--aui-text-muted);">{{ __('Formateur :') }}</span>
                    <strong id="presence-modal-formateur" style="color: var(--aui-text);" x-text="presence.formateur_nom || '—'"></strong>
                </div>
            </div>

            <div id="presence-modal-error"
                 x-show="error"
                 x-cloak
                 class="aui-alert aui-alert-danger text-xs"
                 x-text="error"></div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-t"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <span class="text-xs flex items-center gap-1.5" style="color: var(--aui-text-muted);">
                <i class="fas fa-info-circle"></i>
                <span>{{ __('Obligatoire à chaque séance (S1, S2, S3)') }}</span>
            </span>
            <button type="button"
                    id="btn-confirmer-ma-presence"
                    class="aui-btn aui-btn-success aui-btn-sm"
                    :data-presence-id="presence.id || ''"
                    :disabled="submitting || !presence.id"
                    @click="confirmer()">
                <i class="fas" :class="submitting ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                <span>{{ __('Confirmer ma présence') }}</span>
            </button>
        </div>
    </div>
</div>

@endif
