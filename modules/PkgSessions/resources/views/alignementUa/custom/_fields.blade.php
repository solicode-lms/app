@extends('PkgSessions::alignementUa._fields')

@section('alignementUa-form')
    @parent
    @php
        $uaChannel = $channel ?? 'alignementUa';
        $uaModalIdPrefix = $modalIdPrefix ?? \Illuminate\Support\Str::slug($uaChannel, '-');
        $uaAllOptions = ($uniteApprentissages ?? collect())
            ->map(fn ($ua) => ['id' => (string) $ua->id, 'label' => (string) $ua])
            ->values()
            ->all();
    @endphp
    <script>
        (function () {
            const channel = @json($uaChannel);
            const selectId = @json($uaModalIdPrefix . '_unite_apprentissage_id');
            const createUrl = @json(route('alignementUas.create'));
            const allOptions = @json($uaAllOptions);

            function matches(detail) {
                if (!detail) return false;
                return detail.channel ? detail.channel === channel : detail.entity === 'alignementUa';
            }

            function replaceSelectOptions(items, preserveValue) {
                const selectEl = document.getElementById(selectId);
                if (!selectEl) return;

                const currentVal = preserveValue !== undefined ? String(preserveValue ?? '') : String(selectEl.value ?? '');
                if (window.GappUI?.Select2Adapter?.updateOptions) {
                    window.GappUI.Select2Adapter.updateOptions(selectEl, items || [], currentVal);
                    return;
                }

                const fragment = document.createDocumentFragment();
                const emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.textContent = @json(__('Sélectionnez une option'));
                fragment.appendChild(emptyOpt);

                (items || []).forEach((item) => {
                    const option = document.createElement('option');
                    option.value = String(item.id ?? '');
                    option.textContent = String(item.toString ?? item.label ?? option.value);
                    fragment.appendChild(option);
                });

                selectEl.dataset.gappSyncing = '1';
                selectEl.innerHTML = '';
                selectEl.appendChild(fragment);
                selectEl.value = currentVal;
                delete selectEl.dataset.gappSyncing;
            }

            window.addEventListener('gapp:open-create', async (event) => {
                if (!matches(event.detail)) return;
                const defaultVal = event.detail?.defaults?.unite_apprentissage_id ?? '';
                try {
                    const response = await fetch(createUrl, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    if (!response.ok) return;
                    const payload = await response.json();
                    const uaOptions = payload?.options?.unite_apprentissage_id;
                    if (Array.isArray(uaOptions)) {
                        replaceSelectOptions(uaOptions, defaultVal);
                    }
                } catch (e) {
                    // Conserve les options par défaut en cas d'erreur réseau
                }
            });

            window.addEventListener('gapp:open-edit', (event) => {
                if (!matches(event.detail)) return;
                const val = event.detail?.item?.unite_apprentissage_id ?? '';
                replaceSelectOptions(allOptions, val);
            });

            window.addEventListener('gapp:open-bulk-edit', (event) => {
                if (!matches(event.detail)) return;
                replaceSelectOptions(allOptions, '');
            });
        })();
    </script>
@endsection
