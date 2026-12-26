{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgAutorisation::permission'))
@section('content')
    @include('PkgAutorisation::permission._index')
@endsection
