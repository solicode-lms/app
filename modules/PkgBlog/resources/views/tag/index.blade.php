{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgBlog::tag'))
@section('content')
    @include('PkgBlog::tag._index')
@endsection
