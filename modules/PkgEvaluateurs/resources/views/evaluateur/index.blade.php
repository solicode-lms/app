{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgEvaluateurs::evaluateur'))
@section('content')
    @include('PkgEvaluateurs::evaluateur._index')
@endsection
