{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@extends('layouts.admin')
@section('title', __('Core::msg.edit') . ' ' . __('PkgAbsences::emploiTemp.singular'))
@section('content')
    @include('PkgAbsences::emploiTemp._edit')
@endsection
