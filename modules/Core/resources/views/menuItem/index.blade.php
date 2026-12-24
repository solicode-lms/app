{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('Core::menuItem'))
@section('content')
    @include('Core::menuItem._index')
@endsection
