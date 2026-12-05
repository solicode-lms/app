{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgFormation::module'))
@section('content')
    @include('PkgFormation::module._index')
@endsection
