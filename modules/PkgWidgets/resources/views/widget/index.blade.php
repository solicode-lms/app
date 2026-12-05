{{-- Gapp v3 --}}

@extends('layouts.admin-v3')

@section('title', curd_index_title('PkgWidgets::widget'))

@section('content')
    @include('PkgWidgets::widget._index')
@endsection
