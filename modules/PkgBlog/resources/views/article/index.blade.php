{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@extends('layouts.admin')
@section('title', curd_index_title('PkgBlog::article'))
@section('content')
    @include('PkgBlog::article._index')
@endsection
