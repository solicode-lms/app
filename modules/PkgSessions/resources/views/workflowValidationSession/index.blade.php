{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgSessions::workflowValidationSession'))
@section('content')
    @include('PkgSessions::workflowValidationSession._index')
@endsection
