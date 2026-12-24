@extends('PkgRealisationProjets::realisationProjet._index')

@section('realisationProjet-crud-header')
@parent
@if(!($isMany ?? false))
    <div class="container-fluid mb-2 d-flex justify-content-end">
        <x-guide-aide-button />
    </div>
@endif
@endsection