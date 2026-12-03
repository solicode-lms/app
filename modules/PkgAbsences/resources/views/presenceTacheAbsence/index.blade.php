{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@extends('layouts.admin')
@section('title', curd_index_title('PkgAbsences::presenceTacheAbsence'))
@section('content')
    @include('PkgAbsences::presenceTacheAbsence._index')
@endsection
