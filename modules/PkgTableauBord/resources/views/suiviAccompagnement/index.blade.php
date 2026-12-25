{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgTableauBord::suiviAccompagnement'))
@section('content')
    @include('PkgTableauBord::suiviAccompagnement._index')
@endsection
