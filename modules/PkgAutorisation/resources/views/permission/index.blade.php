{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgAutorisation::permission'))
@section('content')
    @include('PkgAutorisation::permission._index')
@endsection
