{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgGapp::gappPackage'))
@section('content')
    @include('PkgGapp::gappPackage._index')
@endsection
