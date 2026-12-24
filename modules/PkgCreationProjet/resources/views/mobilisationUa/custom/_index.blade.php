@extends('PkgCreationProjet::mobilisationUa._index')

@section('mobilisationUa-index')
@parent
@php
    $channelSlug = \Illuminate\Support\Str::slug($channel ?? 'mobilisationUa', '-');
    $uaFilterLabels = ($uniteApprentissages ?? collect())
        ->mapWithKeys(static fn ($ua) => [(string) $ua->id => (string) $ua])
        ->all();
@endphp
<script>
(function() {
    const root = document.getElementById(@json($channelSlug . '-crud'));
    const uaFilterLabels = @json($uaFilterLabels);
    if (!root) return;

    const selectEl = root.querySelector('select[data-gapp-filter="unite_apprentissage_id"]');
    if (!selectEl) return;

    Array.from(selectEl.options).forEach((opt) => {
        if (opt.value !== '' && Object.prototype.hasOwnProperty.call(uaFilterLabels, opt.value)) {
            opt.textContent = uaFilterLabels[opt.value];
        }
    });

    const $ = window.jQuery;
    if ($ && $.fn && $.fn.select2 && $(selectEl).hasClass('select2-hidden-accessible')) {
        $(selectEl).trigger('change.select2');
    }
})();
</script>
@endsection
