@extends('PkgAbsences::presence._index')

@section('presence-crud-header')
@parent
<script>
    (function () {
        const list = window.crudModalManagersConfig || [];
        list.filter(cfg => cfg && cfg.entity_name === 'presence').forEach(cfg => {
            cfg.tableRefreshInterval = @json($tableRefreshInterval ?? null);
        });
    })();
</script>
@endsection
