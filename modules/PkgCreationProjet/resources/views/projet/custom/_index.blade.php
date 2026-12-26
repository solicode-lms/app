@extends('PkgCreationProjet::projet._index')

@section('projet-index')
@parent
@if(!($isMany ?? false))
<script>
(function() {
    const sessionFilterEl = document.querySelector('#projet-crud [data-gapp-filter="session_formation_id"]');
    if (sessionFilterEl) {
        const col = sessionFilterEl.closest('[class*="col-span-"], [class*="col-"]');
        if (col) {
            col.remove();
        }
    }
})();
</script>
@endif
@endsection
