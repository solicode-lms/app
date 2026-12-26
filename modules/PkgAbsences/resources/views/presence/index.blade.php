{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgAbsences::presence'))
@section('content')
    @include('PkgAbsences::presence._index')
@endsection
