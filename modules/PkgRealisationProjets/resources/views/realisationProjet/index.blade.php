{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgRealisationProjets::realisationProjet'))
@section('content')
    @include('PkgRealisationProjets::realisationProjet._index')
@endsection
