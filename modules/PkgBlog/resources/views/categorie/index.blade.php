{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgBlog::categorie'))
@section('content')
    @include('PkgBlog::categorie._index')
@endsection
