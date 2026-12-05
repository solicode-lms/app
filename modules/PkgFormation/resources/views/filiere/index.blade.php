{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgFormation::filiere'))
@section('content')
    @include('PkgFormation::filiere._index')
@endsection
