{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgSessions::livrableSession'))
@section('content')
    @include('PkgSessions::livrableSession._index')
@endsection
