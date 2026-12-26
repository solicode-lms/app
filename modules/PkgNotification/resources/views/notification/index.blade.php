{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgNotification::notification'))
@section('content')
    @include('PkgNotification::notification._index')
@endsection
