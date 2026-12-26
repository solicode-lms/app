{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgEvaluateurs::evaluationRealisationProjet'))
@section('content')
    @include('PkgEvaluateurs::evaluationRealisationProjet._index')
@endsection
