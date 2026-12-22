@extends('PkgAbsences::presence._index')

@section('presence-crud-header')
@parent
@if(!($isMany ?? false))
    <div class="container-fluid mb-2 d-flex justify-content-end">
        <x-guide-aide-button />
    </div>
@endif
<script>
    (function () {
        const list = window.crudModalManagersConfig || [];
        list.filter(cfg => cfg && cfg.entity_name === 'presence').forEach(cfg => {
            cfg.tableRefreshInterval = @json($tableRefreshInterval ?? null);
        });
    })();
</script>
@endsection
