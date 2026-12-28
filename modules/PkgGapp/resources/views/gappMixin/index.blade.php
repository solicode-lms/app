{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgGapp::gappMixin'))
@section('content')
    @include('PkgGapp::gappMixin._index')
@endsection
