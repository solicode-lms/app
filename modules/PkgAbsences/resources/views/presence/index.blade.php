{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@extends('layouts.admin')
@section('title', curd_index_title('PkgAbsences::presence'))
@section('content')
    @include('PkgAbsences::presence._index')
@endsection
