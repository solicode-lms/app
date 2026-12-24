{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgCreationProjet::projet'))
@section('content')
    @include('PkgCreationProjet::projet._index')
@endsection
