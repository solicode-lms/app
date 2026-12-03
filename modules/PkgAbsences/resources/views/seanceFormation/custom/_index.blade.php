@extends('PkgAbsences::seanceFormation._index')

@section('seanceFormation-crud-header')
@parent
<script>
    (function () {
        const list = window.crudModalManagersConfig || [];
        list.filter(cfg => cfg && cfg.entity_name === 'seanceFormation').forEach(cfg => {
            cfg.tableRefreshInterval = @json($tableRefreshInterval ?? null);
        });
    })();
</script>
@endsection
