{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgAutorisation::user'))
@section('content')
    @include('PkgAutorisation::user._index')
@endsection
