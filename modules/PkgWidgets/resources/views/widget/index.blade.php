{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgWidgets::widget'))
@section('content')
    @include('PkgWidgets::widget._index')
@endsection
