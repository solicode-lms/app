{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgAbsences::presenceTacheAbsence'))
@section('content')
    @include('PkgAbsences::presenceTacheAbsence._index')
@endsection
