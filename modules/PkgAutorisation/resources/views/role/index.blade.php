{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgAutorisation::role'))
@section('content')
    @include('PkgAutorisation::role._index')
@endsection
