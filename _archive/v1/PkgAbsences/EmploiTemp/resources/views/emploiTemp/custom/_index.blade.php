@extends('PkgAbsences::emploiTemp._index')

@section('emploiTemp-crud-header')
@parent
<script>
    (function () {
        const list = window.crudModalManagersConfig || [];
        list.filter(cfg => cfg && cfg.entity_name === 'emploiTemp').forEach(cfg => {
            cfg.tableRefreshInterval = @json($tableRefreshInterval ?? null);
            cfg.afterCreateAction = 'show';
            cfg.edit_has_many = false;
        });
    })();
</script>
@endsection
