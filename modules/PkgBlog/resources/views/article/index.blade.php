{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgBlog::article'))
@section('content')
    @include('PkgBlog::article._index')
@endsection
