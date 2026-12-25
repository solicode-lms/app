@extends('PkgRealisationTache::realisationTache._fields')

@php
    $channel = $channel ?? 'realisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $tachesMetaPayload = $tachesMeta ?? [];
@endphp

@section('realisationTache-form')
@parent
@once
<script>
(function () {
    const tachesMeta = @json($tachesMetaPayload);

    function syncRealisationTacheModalFields(modalPrefix, detail) {
        const form = document.getElementById(modalPrefix + '-form');
        if (!form) return;

        const item = detail?.item || {};
        const tacheId = String(item.tache_id ?? form.querySelector('[name="tache_id"]')?.value ?? '');
        const meta = tachesMeta[tacheId] || {};

        // 1) Barème dynamique sur note (step 0.25, min 0, max = tache.note)
        const noteInput = document.getElementById(modalPrefix + '_note');
        if (noteInput) {
            noteInput.setAttribute('step', '0.25');
            noteInput.setAttribute('min', '0');
            if (meta.note !== null && meta.note !== undefined) {
                noteInput.setAttribute('max', String(meta.note));
            } else {
                noteInput.removeAttribute('max');
            }

            let hint = noteInput.parentElement?.querySelector('.gapp-note-bareme-hint');
            if (!hint && noteInput.parentElement) {
                hint = document.createElement('small');
                hint.className = 'form-text text-muted gapp-note-bareme-hint';
                noteInput.parentElement.appendChild(hint);
            }
            if (hint) {
                const baremeText = (meta.note !== null && meta.note !== undefined)
                    ? 'Barème : 0 à ' + Number(meta.note).toFixed(2)
                    : '';
                const avgText = (item.average_note !== null && item.average_note !== undefined)
                    ? 'Moyenne : ' + Number(item.average_note).toFixed(2)
                    : '';
                hint.textContent = [baremeText, avgText].filter(Boolean).join(' · ');
            }
        }

        // 2) Visibilité de is_live_coding selon is_live_coding_task (hors bulk)
        const lcInput = document.getElementById(modalPrefix + '_is_live_coding');
        const lcGroup = lcInput?.closest('.form-group');
        if (lcGroup) {
            if (detail?.type === 'bulk' || meta.is_live_coding_task === undefined) {
                lcGroup.style.display = '';
            } else {
                lcGroup.style.display = meta.is_live_coding_task ? '' : 'none';
            }
        }

        // 3) Aide non-modale sur remarques_formateur (évite toute modale imbriquée)
        const remInput = document.getElementById(modalPrefix + '_remarques_formateur');
        if (remInput && remInput.parentElement && !remInput.parentElement.querySelector('.gapp-revision-hint')) {
            const info = document.createElement('small');
            info.className = 'form-text text-info gapp-revision-hint mt-1';
            info.innerHTML = '<i class="fas fa-info-circle mr-1"></i>'
                + 'Ajouter ou modifier une remarque formateur bascule la tâche en « Révision nécessaire » (hors états finaux ou changement d’état manuel).';
            remInput.parentElement.appendChild(info);
        }
    }

    ['gapp:open-create', 'gapp:open-edit', 'gapp:open-bulk-edit'].forEach((evtName) => {
        window.addEventListener(evtName, (event) => {
            const detail = event.detail || {};
            if (detail.entity && detail.entity !== 'realisationTache') return;
            const channel = detail.channel || 'realisationTache';
            const prefix = channel.replace(/[^a-zA-Z0-9]+/g, '-').replace(/^-|-$/g, '');
            setTimeout(() => syncRealisationTacheModalFields(prefix, { ...detail, type: evtName }), 20);
        });
    });
})();
</script>
@endonce
@endsection
