{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgSessions::sessionValidation'))
@section('content')
    @include('PkgSessions::sessionValidation._index')
@endsection
