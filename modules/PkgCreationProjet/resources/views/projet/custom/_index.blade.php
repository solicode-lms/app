@extends('PkgCreationProjet::projet._index')

@section('projet-index')
@if(!($isMany ?? false))
    <div class="container-fluid mb-2 d-flex justify-content-end">
        <x-guide-aide-button />
    </div>
@endif
@parent
@if(!($isMany ?? false))
<script>
(function() {
    const sessionFilterEl = document.querySelector('#projet-crud [data-gapp-filter="session_formation_id"]');
    if (sessionFilterEl) {
        const col = sessionFilterEl.closest('[class*="col-"]');
        if (col) {
            col.remove();
        }
    }
})();
</script>
@endif
@endsection
