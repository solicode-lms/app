{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgCompetences::chapitre'))
@section('content')
    @include('PkgCompetences::chapitre._index')
@endsection
