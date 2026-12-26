{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgFormation::formateur'))
@section('content')
    @include('PkgFormation::formateur._index')
@endsection
