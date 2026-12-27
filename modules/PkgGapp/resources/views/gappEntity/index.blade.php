{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgGapp::gappEntity'))
@section('content')
    @include('PkgGapp::gappEntity._index')
@endsection
