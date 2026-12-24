{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgGapp::ePackage'))
@section('content')
    @include('PkgGapp::ePackage._index')
@endsection
