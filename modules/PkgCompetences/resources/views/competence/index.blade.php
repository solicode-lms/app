{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgCompetences::competence'))
@section('content')
    @include('PkgCompetences::competence._index')
@endsection
