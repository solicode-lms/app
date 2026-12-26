@extends('PkgEvaluateurs::evaluationRealisationTache._fields')

@section('evaluationRealisationTache-form')
@parent
@php
    $channel = $channel ?? 'evaluationRealisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
@endphp
<script>
(function() {
    const channelName = @json($channel);
    const prefix = @json($modalIdPrefix);
    const modalId = `${prefix}-form-modal`;

    window.__gappEvalTacheNoteInit = window.__gappEvalTacheNoteInit || {};
    if (window.__gappEvalTacheNoteInit[modalId]) {
        return;
    }
    window.__gappEvalTacheNoteInit[modalId] = true;

    const getNoteEl = () => document.getElementById(`${prefix}_note`);

    function applyBaremeHint(maxNote) {
        const noteEl = getNoteEl();
        if (!noteEl) return;

        noteEl.min = '0';
        noteEl.step = '0.25';
        if (maxNote !== null && maxNote !== undefined && maxNote !== '') {
            const maxVal = Number(maxNote);
            if (Number.isFinite(maxVal)) {
                noteEl.max = String(maxVal);
                noteEl.placeholder = `Note (0 à ${maxVal.toFixed(2)})`;
            }
        } else {
            noteEl.removeAttribute('max');
            noteEl.placeholder = 'Note';
        }

        const col = noteEl.closest('[class*="md:col-span-"]') || noteEl.parentElement;
        if (!col) return;
        let help = col.querySelector('[data-gapp-eval-bareme-hint="1"]');
        if (!help) {
            help = document.createElement('p');
            help.dataset.gappEvalBaremeHint = '1';
            help.className = 'aui-help mt-1';
            const errorEl = col.querySelector('.aui-error');
            if (errorEl) {
                col.insertBefore(help, errorEl);
            } else {
                col.appendChild(help);
            }
        }

        if (maxNote !== null && maxNote !== undefined && maxNote !== '') {
            const maxVal = Number(maxNote);
            help.textContent = Number.isFinite(maxVal) ? `Barème : 0 à ${maxVal.toFixed(2)}` : '';
            help.classList.toggle('hidden', !Number.isFinite(maxVal));
        } else {
            help.textContent = '';
            help.classList.add('hidden');
        }
    }

    function matchesChannel(detail) {
        if (!detail) return false;
        return detail.channel ? detail.channel === channelName : detail.entity === 'evaluationRealisationTache';
    }

    document.addEventListener('focusin', (event) => {
        if (event.target?.id === `${prefix}_note` && typeof event.target.select === 'function') {
            event.target.select();
        }
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        const maxNote = event.detail?.item?.max_note ?? null;
        setTimeout(() => applyBaremeHint(maxNote), 30);
    });

    window.addEventListener('gapp:open-create', (event) => {
        if (!matchesChannel(event.detail)) return;
        setTimeout(() => applyBaremeHint(null), 30);
    });
})();
</script>
@endsection
