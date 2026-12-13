{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgSessions::sessionFormation'))
@section('content')
    @include('PkgSessions::sessionFormation._index')
@endsection
