{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgApprenants::apprenant'))
@section('content')
    @include('PkgApprenants::apprenant._index')
@endsection
