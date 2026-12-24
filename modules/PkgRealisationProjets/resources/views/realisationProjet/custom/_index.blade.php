@extends('PkgRealisationProjets::realisationProjet._index')

@section('realisationProjet-index')
@if(!($isMany ?? false))
    <div class="container-fluid mb-2 d-flex justify-content-end">
        <x-guide-aide-button />
    </div>
@endif
@parent
@endsection