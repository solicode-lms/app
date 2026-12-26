{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgBlog::article'))
@section('content')
    @include('PkgBlog::article._index')
@endsection
