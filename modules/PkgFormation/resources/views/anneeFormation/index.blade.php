{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgFormation::anneeFormation'))
@section('content')
    @include('PkgFormation::anneeFormation._index')
@endsection
