{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgFormation::formateur'))
@section('content')
    @include('PkgFormation::formateur._index')
@endsection
