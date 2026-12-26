@extends('PkgRealisationTache::tacheAffectation._fields')

@section('tacheAffectation-form')
@parent
@once
<script>
(function () {
    function enhanceSeuilLiveCodingField(modalPrefix, isCreate) {
        const input = document.getElementById(modalPrefix + '_seuil_live_coding');
        if (!input) return;

        input.setAttribute('min', '1');
        input.setAttribute('max', '100');

        if (isCreate && (input.value === '' || input.value === null)) {
            input.value = '50';
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }

        const group = input.closest('[x-show]') || input.parentElement;
        if (group && !group.querySelector('.gapp-seuil-hint')) {
            const hint = document.createElement('p');
            hint.className = 'aui-help mt-1 gapp-seuil-hint';
            hint.textContent = 'Seuil effectif (%) pour déclencher le Live coding sur cette tâche pour cette affectation (1 à 100 %).';
            group.appendChild(hint);
        }
    }

    ['gapp:open-create', 'gapp:open-edit', 'gapp:open-bulk-edit'].forEach((evtName) => {
        window.addEventListener(evtName, (event) => {
            const detail = event.detail || {};
            if (detail.entity && detail.entity !== 'tacheAffectation') return;
            const channel = detail.channel || 'tacheAffectation';
            const prefix = channel.replace(/[^a-zA-Z0-9]+/g, '-').replace(/^-|-$/g, '');
            setTimeout(() => enhanceSeuilLiveCodingField(prefix, evtName === 'gapp:open-create'), 20);
        });
    });
})();
</script>
@endonce
@endsection
