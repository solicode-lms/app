{{-- Gapp v3 --}}

@extends('layouts.admin-v3')

@section('title', curd_index_title('PkgWidgets::widgetUtilisateur'))

@section('content')
    @include('PkgWidgets::widgetUtilisateur._index')
@endsection
