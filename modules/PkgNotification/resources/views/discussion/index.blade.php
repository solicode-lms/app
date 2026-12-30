{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgNotification::discussion'))
@section('content')
    @include('PkgNotification::discussion._index')
@endsection
