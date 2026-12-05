{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgCreationProjet::resource'))
@section('content')
    @include('PkgCreationProjet::resource._index')
@endsection
