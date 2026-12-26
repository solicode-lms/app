{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgAutorisation::user'))
@section('content')
    @include('PkgAutorisation::user._index')
@endsection
